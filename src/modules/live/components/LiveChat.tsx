import React, { useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { FlatList, Pressable, StyleSheet, Text, TextInput, View } from "react-native";
import type { LiveChatDraftMessage } from "../hooks/useLiveChat";

type Props = {
  messages: LiveChatDraftMessage[];
  isSending?: boolean;
  onSend: (text: string) => void | Promise<void>;
};

export default function LiveChat({ messages, isSending, onSend }: Props) {
  const [draft, setDraft] = useState("");

  const submit = () => {
    const text = draft.trim();
    if (!text || isSending) return;
    setDraft("");
    void onSend(text);
  };

  return (
    <View style={styles.root}>
      <FlatList
        data={messages.slice(-40)}
        keyExtractor={(item, index) => `${item.id}-${index}`}
        renderItem={({ item }) => (
          <View style={styles.messageRow}>
            <Text numberOfLines={1} style={styles.user}>{item.user}</Text>
            <Text style={styles.message}>{item.message}</Text>
          </View>
        )}
        style={styles.list}
      />
      <View style={styles.composer}>
        <TextInput
          value={draft}
          onChangeText={setDraft}
          placeholder="Commenter"
          placeholderTextColor="rgba(255,255,255,0.55)"
          style={styles.input}
        />
        <Pressable onPress={submit} style={[styles.sendButton, isSending && styles.sendDisabled]}>
          <Ionicons name="send" size={16} color="#FFFFFF" />
        </Pressable>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { gap: 8 },
  composer: {
    alignItems: "center",
    backgroundColor: "rgba(255,255,255,0.13)",
    borderColor: "rgba(255,255,255,0.18)",
    borderRadius: 22,
    borderWidth: 1,
    flexDirection: "row",
    gap: 8,
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  input: { color: "#FFFFFF", flex: 1, fontSize: 13, fontWeight: "700", minHeight: 30 },
  list: { maxHeight: 150 },
  message: { color: "#FFFFFF", flex: 1, fontSize: 12, fontWeight: "700" },
  messageRow: {
    alignItems: "center",
    backgroundColor: "rgba(0,0,0,0.24)",
    borderRadius: 16,
    flexDirection: "row",
    gap: 8,
    marginBottom: 5,
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  sendButton: {
    alignItems: "center",
    backgroundColor: "#C8441A",
    borderRadius: 18,
    height: 32,
    justifyContent: "center",
    width: 32,
  },
  sendDisabled: { opacity: 0.55 },
  user: { color: "#FDE68A", fontSize: 12, fontWeight: "900", maxWidth: 82 },
});

