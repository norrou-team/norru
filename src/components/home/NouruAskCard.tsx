import React, { useEffect, useMemo, useRef } from "react";
import { Ionicons } from "@expo/vector-icons";
import { Animated, Easing, Pressable, ScrollView, StyleSheet, Text, View } from "react-native";

import { useTheme } from "../../context/ThemeContext";
import { useCurrency } from "../../context/CurrencyContext";
import { nouruUi } from "../../theme/nouruUi";

type Props = {
  /** Ouvre Nourú IA avec la question (ou sans, pour simplement l'ouvrir). */
  onAsk: (question?: string) => void;
  /** Contenu calculé par le serveur pour CE client (salutation, information utile, demandes tirées de ses goûts). */
  greeting?: string;
  insight?: string;
  prompts?: string[];
};

/**
 * Carte d'accueil « Nourú IA », compacte et personnelle : une ligne de salutation, une information utile,
 * trois demandes prêtes (propres au client) et un accès direct à la conversation.
 */
export default function NouruAskCard({ onAsk, greeting, insight, prompts }: Props) {
  const { mode } = useTheme();
  const { displayCurrency } = useCurrency();
  const ui = useMemo(() => nouruUi(mode === "dark"), [mode]);

  // Repli (accueil pas encore chargé) : idées génériques, budget dans la devise du client.
  const budget = displayCurrency === "CDF" ? "500 000 FC" : "200 $";
  const ideas = prompts && prompts.length > 0 ? prompts.slice(0, 3) : [`Un bon plan à moins de ${budget}`, "Une idée cadeau", "Montre-moi les tendances"];

  // Petite respiration de l'icône : la carte paraît « vivante » sans distraire.
  const pulse = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const loop = Animated.loop(Animated.sequence([
      Animated.timing(pulse, { toValue: 1, duration: 1400, easing: Easing.inOut(Easing.sin), useNativeDriver: true }),
      Animated.timing(pulse, { toValue: 0, duration: 1400, easing: Easing.inOut(Easing.sin), useNativeDriver: true }),
    ]));
    loop.start();
    return () => loop.stop();
  }, [pulse]);

  return (
    <View style={[styles.card, { backgroundColor: ui.card, borderColor: ui.border }]}>
      <Pressable accessibilityRole="button" accessibilityLabel="Ouvrir Nourú IA" onPress={() => onAsk()} style={styles.head}>
        <Animated.View style={[styles.logo, { backgroundColor: ui.ink, transform: [{ scale: pulse.interpolate({ inputRange: [0, 1], outputRange: [1, 1.06] }) }] }]}>
          <Ionicons name="sparkles" size={16} color={ui.onInk} />
        </Animated.View>
        <View style={{ flex: 1, minWidth: 0 }}>
          <Text style={[styles.title, { color: ui.ink }]} numberOfLines={1}>
            {greeting ? `${greeting} · ` : ""}<Text style={{ color: ui.accent }}>Nourú IA</Text>
          </Text>
          <Text style={[styles.sub, { color: ui.muted }]} numberOfLines={2}>{insight || "Dites ce que vous cherchez, je compare les boutiques pour vous."}</Text>
        </View>
      </Pressable>

      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.ideas}>
        {ideas.map((idea) => (
          <Pressable key={idea} accessibilityRole="button" accessibilityLabel={`Demander : ${idea}`} onPress={() => onAsk(idea)} style={[styles.idea, { backgroundColor: ui.soft }]}>
            <Text numberOfLines={1} style={[styles.ideaText, { color: ui.ink }]}>{idea}</Text>
          </Pressable>
        ))}
      </ScrollView>

      <Pressable accessibilityRole="button" accessibilityLabel="Poser une question à Nourú IA" onPress={() => onAsk()} style={[styles.ask, { borderColor: ui.border, backgroundColor: ui.soft }]}>
        <Text style={[styles.askText, { color: ui.faint }]} numberOfLines={1}>Posez votre question…</Text>
        <View style={[styles.send, { backgroundColor: ui.accent }]}>
          <Ionicons name="arrow-up" size={15} color="#FFFFFF" />
        </View>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  card: { marginHorizontal: 16, marginTop: 12, paddingHorizontal: 14, paddingTop: 12, paddingBottom: 12, borderRadius: 18, borderWidth: 1, gap: 10 },
  head: { flexDirection: "row", alignItems: "center", gap: 10 },
  logo: { width: 32, height: 32, borderRadius: 10, alignItems: "center", justifyContent: "center" },
  title: { fontSize: 15, fontWeight: "800" },
  sub: { fontSize: 12.5, lineHeight: 17, marginTop: 1 },
  ideas: { gap: 6 },
  idea: { height: 30, paddingHorizontal: 12, borderRadius: 15, justifyContent: "center", maxWidth: 230 },
  ideaText: { fontSize: 12.5, fontWeight: "700" },
  ask: { flexDirection: "row", alignItems: "center", height: 38, paddingLeft: 14, paddingRight: 4, borderRadius: 19, borderWidth: 1, gap: 8 },
  askText: { flex: 1, fontSize: 13.5 },
  send: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center" },
});
