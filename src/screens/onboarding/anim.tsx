import React, { useEffect, useRef } from "react";
import { Animated, Easing, StyleProp, ViewStyle } from "react-native";

/** Oscillation douce (flottement) — valeur en px, pilotée nativement. */
export function useFloat(amplitude = 8, duration = 2600, delay = 0) {
  const v = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(v, { toValue: 1, duration, delay, easing: Easing.inOut(Easing.sin), useNativeDriver: true }),
        Animated.timing(v, { toValue: 0, duration, easing: Easing.inOut(Easing.sin), useNativeDriver: true }),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [v, duration, delay]);
  return v.interpolate({ inputRange: [0, 1], outputRange: [-amplitude, amplitude] });
}

/** Boucle 0 → 1 (ondes, balayage, rotation). Ne tourne que si `running`. */
export function useLoop(duration = 2400, running = true, delay = 0, easing: (t: number) => number = Easing.linear) {
  const v = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    if (!running) {
      v.setValue(0);
      return;
    }
    v.setValue(0);
    const loop = Animated.loop(Animated.timing(v, { toValue: 1, duration, delay, easing, useNativeDriver: true }));
    loop.start();
    return () => loop.stop();
  }, [v, duration, delay, running, easing]);
  return v;
}

/** Entrée (0 → 1) quand la page devient active ; retour à 0 quand elle est quittée. */
export function useReveal(active: boolean, delay = 0, duration = 650) {
  const v = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const anim = Animated.timing(v, {
      toValue: active ? 1 : 0,
      duration: active ? duration : 200,
      delay: active ? delay : 0,
      easing: active ? Easing.out(Easing.cubic) : Easing.in(Easing.quad),
      useNativeDriver: true,
    });
    anim.start();
    return () => anim.stop();
  }, [v, active, delay, duration]);
  return v;
}

type RevealProps = {
  active: boolean;
  delay?: number;
  dy?: number;
  dx?: number;
  from?: number; // échelle de départ (1 = aucune)
  duration?: number;
  style?: StyleProp<ViewStyle>;
  children?: React.ReactNode;
};

/** Apparition en fondu + glissement (+ léger zoom) déclenchée à l'activation de la page. */
export function Reveal({ active, delay = 0, dy = 24, dx = 0, from = 1, duration = 650, style, children }: RevealProps) {
  const v = useReveal(active, delay, duration);
  return (
    <Animated.View
      style={[
        style,
        {
          opacity: v,
          transform: [
            { translateY: v.interpolate({ inputRange: [0, 1], outputRange: [dy, 0] }) },
            { translateX: v.interpolate({ inputRange: [0, 1], outputRange: [dx, 0] }) },
            { scale: v.interpolate({ inputRange: [0, 1], outputRange: [from, 1] }) },
          ],
        },
      ]}
    >
      {children}
    </Animated.View>
  );
}
