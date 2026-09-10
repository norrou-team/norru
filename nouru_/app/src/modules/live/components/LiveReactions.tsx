import React from "react";
import { Ionicons } from "@expo/vector-icons";
import { Pressable, StyleSheet, Text, View } from "react-native";

type Reaction = "like" | "love" | "fire" | "wow";

type Props = {
  likes: number;
  onReact: (reaction: Reaction) => void;
};

type IoniconName = React.ComponentProps<typeof Ionicons>["name"];

const reactions: Array<{ key: Reaction; icon: IoniconName; label: string }> = [
  { key: "like", icon: "heart", label: "Like" },
  { key: "love", icon: "sparkles", label: "Love" },
  { key: "fire", icon: "flame", label: "Hot" },
  { key: "wow", icon: "happy", label: "Wow" },
];

export default function LiveReactions({ likes, onReact }: Props) {
  return (
    <View style={styles.root}>
      <Text style={styles.count}>{likes.toLocaleString("fr-FR")}</Text>
      {reactions.map((reaction) => (
        <Pressable key={reaction.key} onPress={() => onReact(reaction.key)} style={styles.button}>
          <Ionicons name={reaction.icon} size={18} color="#FFFFFF" />
          <Text style={styles.label}>{reaction.label}</Text>
        </Pressable>
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  root: { alignItems: "center", gap: 9 },
  button: {
    alignItems: "center",
    backgroundColor: "rgba(255,255,255,0.14)",
    borderColor: "rgba(255,255,255,0.18)",
    borderRadius: 22,
    borderWidth: 1,
    height: 44,
    justifyContent: "center",
    width: 44,
  },
  count: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  label: { color: "rgba(255,255,255,0.76)", fontSize: 8, fontWeight: "800" },
});
