import React, { memo, useEffect, useRef } from "react";
import { Ionicons } from "@expo/vector-icons";
import { Animated, Easing, StyleSheet, Text } from "react-native";

type Props = { icon: React.ComponentProps<typeof Ionicons>["name"]; color: string; drift: number; onDone?: () => void; /** Emoji envoyé dans le chat : il monte à l'écran comme une réaction. */ emoji?: string };

/** Réaction qui monte et s'efface (animation native, une seule fois, aucune boucle). */
function FloatingReactionBase({ icon, color, drift, onDone, emoji }: Props) {
  const t = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.timing(t, { toValue: 1, duration: 1700, easing: Easing.out(Easing.quad), useNativeDriver: true }).start(() => onDone?.());
  }, [t, onDone]);
  return (
    <Animated.View
      pointerEvents="none"
      style={[
        styles.item,
        {
          opacity: t.interpolate({ inputRange: [0, 0.1, 0.8, 1], outputRange: [0, 1, 1, 0] }),
          transform: [
            { translateY: t.interpolate({ inputRange: [0, 1], outputRange: [0, -190] }) },
            { translateX: t.interpolate({ inputRange: [0, 0.5, 1], outputRange: [0, drift, -drift * 0.5] }) },
            { scale: t.interpolate({ inputRange: [0, 0.15, 1], outputRange: [0.5, 1.1, 0.9] }) },
          ],
        },
      ]}
    >
      {emoji ? <Text style={{ fontSize: 28 }}>{emoji}</Text> : <Ionicons name={icon} size={26} color={color} />}
    </Animated.View>
  );
}

export const FloatingReaction = memo(FloatingReactionBase);

const styles = StyleSheet.create({ item: { position: "absolute", bottom: 0, right: 0 } });

type TapProps = { x: number; y: number; tilt: number; color?: string; onDone?: () => void };

/** Cœur qui apparaît sous le doigt (double tapotement façon TikTok), grossit, monte un peu puis s'efface. */
function TapHeartBase({ x, y, tilt, color = "#FF3B5C", onDone }: TapProps) {
  const t = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.timing(t, { toValue: 1, duration: 900, easing: Easing.out(Easing.cubic), useNativeDriver: true }).start(() => onDone?.());
  }, [t, onDone]);
  return (
    <Animated.View
      pointerEvents="none"
      style={[
        tapStyles.heart,
        {
          left: x - 40,
          top: y - 40,
          opacity: t.interpolate({ inputRange: [0, 0.12, 0.7, 1], outputRange: [0, 1, 1, 0] }),
          transform: [
            { translateY: t.interpolate({ inputRange: [0, 1], outputRange: [0, -70] }) },
            { rotate: `${tilt}deg` },
            { scale: t.interpolate({ inputRange: [0, 0.18, 0.3, 1], outputRange: [0.3, 1.25, 1, 1.15] }) },
          ],
        },
      ]}
    >
      <Ionicons name="heart" size={80} color={color} />
    </Animated.View>
  );
}

export const TapHeart = memo(TapHeartBase);

const tapStyles = StyleSheet.create({
  heart: { position: "absolute", width: 80, height: 80, alignItems: "center", justifyContent: "center", textShadowColor: "rgba(0,0,0,0.25)" },
});
