import React, { memo, useCallback, useEffect, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  FlatList,
  Image,
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  View,
  type NativeScrollEvent,
  type NativeSyntheticEvent,
  type StyleProp,
  type ViewStyle,
} from "react-native";

export type LiveChatMessage = {
  id: string;
  userId?: number;
  user: string;
  text: string;
  avatarColor?: string;
  avatarUrl?: string;
  badge?: string;
  /** Message du système (« X a rejoint le live », « X a ajouté au panier »…) : ligne discrète sans avatar. */
  system?: boolean;
};

const ACCENT = "#C8441A";

type PanelProps = {
  messages: LiveChatMessage[];
  maxHeight: number;
  style?: StyleProp<ViewStyle>;
  emptyText?: string;
  /** Appui long sur un message (signaler, supprimer, exclure…). */
  onLongPressMessage?: (message: LiveChatMessage) => void;
  /** Charge des messages plus anciens quand on remonte tout en haut. */
  onReachTop?: () => void;
};

/**
 * Chat du live : défilable (haut/bas), suit automatiquement les nouveaux messages tant que l'on est en bas,
 * sinon affiche « n nouveaux messages » sans bousculer la lecture.
 */
function LiveChatPanelBase({ messages, maxHeight, style, emptyText, onLongPressMessage, onReachTop }: PanelProps) {
  const listRef = useRef<FlatList<LiveChatMessage> | null>(null);
  const atBottom = useRef(true);
  const seen = useRef(messages.length);
  const [unread, setUnread] = useState(0);

  useEffect(() => {
    const added = messages.length - seen.current;
    seen.current = messages.length;
    if (added <= 0) return;
    if (atBottom.current) {
      requestAnimationFrame(() => listRef.current?.scrollToEnd({ animated: true }));
    } else {
      setUnread((n) => n + added);
    }
  }, [messages]);

  const onScroll = useCallback((e: NativeSyntheticEvent<NativeScrollEvent>) => {
    const { contentOffset, layoutMeasurement, contentSize } = e.nativeEvent;
    const bottom = contentOffset.y + layoutMeasurement.height >= contentSize.height - 28;
    atBottom.current = bottom;
    if (contentOffset.y <= 4 && onReachTop) onReachTop();
    if (bottom) setUnread((n) => (n === 0 ? n : 0));
  }, [onReachTop]);

  const jumpToEnd = useCallback(() => {
    atBottom.current = true;
    setUnread(0);
    listRef.current?.scrollToEnd({ animated: true });
  }, []);

  if (messages.length === 0) {
    return emptyText ? (
      <View style={[styles.emptyPill, style]} pointerEvents="none">
        <Text style={styles.emptyText}>{emptyText}</Text>
      </View>
    ) : null;
  }

  return (
    <View style={[{ maxHeight }, style]} pointerEvents="box-none">
      <FlatList
        ref={listRef}
        data={messages}
        keyExtractor={(m) => m.id}
        style={{ flexGrow: 0 }}
        contentContainerStyle={styles.listContent}
        showsVerticalScrollIndicator={false}
        nestedScrollEnabled
        onScroll={onScroll}
        scrollEventThrottle={64}
        initialNumToRender={14}
        maxToRenderPerBatch={10}
        windowSize={7}
        removeClippedSubviews={false}
        onContentSizeChange={() => {
          if (atBottom.current) listRef.current?.scrollToEnd({ animated: false });
        }}
        renderItem={({ item }) => <Bubble message={item} onLongPress={onLongPressMessage} />}
      />
      {unread > 0 ? (
        <Pressable accessibilityRole="button" onPress={jumpToEnd} style={styles.unreadPill}>
          <Ionicons name="arrow-down" size={13} color="#FFFFFF" />
          <Text style={styles.unreadText}>{unread > 1 ? `${unread} nouveaux messages` : "Nouveau message"}</Text>
        </Pressable>
      ) : null}
    </View>
  );
}

const Bubble = memo(function Bubble({ message, onLongPress }: { message: LiveChatMessage; onLongPress?: (message: LiveChatMessage) => void }) {
  if (message.system) {
    return (
      <View style={styles.systemLine}>
        {message.avatarUrl ? <Image source={{ uri: message.avatarUrl }} style={styles.systemAvatar} /> : <View style={styles.systemDot} />}
        <Text style={styles.systemText}>
          <Text style={styles.systemUser}>{message.user}</Text>
          {` ${message.text}`}
        </Text>
      </View>
    );
  }
  const isSeller = message.badge === "Vendeur" || message.badge === "Boutique" || message.badge === "Fournisseur";
  return (
    <Pressable onLongPress={onLongPress ? () => onLongPress(message) : undefined} delayLongPress={350} style={styles.bubble}>
      {message.avatarUrl ? (
        <Image source={{ uri: message.avatarUrl }} style={styles.avatar} />
      ) : (
        <View style={[styles.avatar, { backgroundColor: message.avatarColor || "#3F3F46" }]}>
          <Text style={styles.avatarText}>{(message.user || "?").charAt(0).toUpperCase()}</Text>
        </View>
      )}
      <View style={styles.bubbleBody}>
        <Text style={styles.line}>
          <Text style={[styles.user, isSeller && { color: "#FDBA9B" }]}>{message.user}</Text>
          {message.badge ? <Text style={styles.badge}>{`  ${message.badge}`}</Text> : null}
          {"  "}
          <Text style={styles.text}>{message.text}</Text>
        </Text>
      </View>
    </Pressable>
  );
});

export const LiveChatPanel = memo(LiveChatPanelBase);

type ComposerProps = {
  placeholder: string;
  disabled?: boolean;
  onSend: (text: string) => void;
  /** Bouton à droite du champ (ex. réaction rapide). */
  right?: React.ReactNode;
  style?: StyleProp<ViewStyle>;
};

/** Champ de saisie isolé : taper n'entraîne aucun rendu de la vidéo ni de la liste du live. */
function LiveComposerBase({ placeholder, disabled, onSend, right, style }: ComposerProps) {
  const [draft, setDraft] = useState("");
  const submit = useCallback(() => {
    const text = draft.trim();
    if (!text || disabled) return;
    setDraft("");
    onSend(text);
  }, [draft, disabled, onSend]);

  return (
    <View style={[styles.composer, style]}>
      <TextInput
        value={draft}
        onChangeText={setDraft}
        editable={!disabled}
        placeholder={placeholder}
        placeholderTextColor="rgba(255,255,255,0.55)"
        style={styles.input}
        maxLength={240}
        returnKeyType="send"
        blurOnSubmit={false}
        onSubmitEditing={submit}
      />
      {draft.trim().length > 0 ? (
        <Pressable accessibilityRole="button" accessibilityLabel="Envoyer" onPress={submit} hitSlop={8} style={styles.send}>
          <Ionicons name="arrow-up" size={18} color="#FFFFFF" />
        </Pressable>
      ) : (
        right ?? null
      )}
    </View>
  );
}

export const LiveComposer = memo(LiveComposerBase);

const styles = StyleSheet.create({
  listContent: { gap: 5, paddingTop: 2, paddingBottom: 2 },
  bubble: { flexDirection: "row", alignItems: "flex-start", gap: 7, alignSelf: "flex-start", maxWidth: "100%", paddingVertical: 6, paddingHorizontal: 9, borderRadius: 14, backgroundColor: "rgba(10,10,10,0.58)" },
  avatar: { width: 24, height: 24, borderRadius: 12, alignItems: "center", justifyContent: "center", overflow: "hidden", marginTop: 1 },
  avatarText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "900" },
  bubbleBody: { flexShrink: 1 },
  line: { color: "#FFFFFF", fontSize: 13.5, lineHeight: 19, textShadowColor: "rgba(0,0,0,0.45)", textShadowRadius: 2 },
  user: { color: "rgba(255,255,255,0.8)", fontWeight: "800", fontSize: 12.5 },
  badge: { color: "#FDBA9B", fontWeight: "800", fontSize: 10.5 },
  text: { color: "#FFFFFF", fontWeight: "500" },
  systemLine: { flexDirection: "row", alignItems: "center", gap: 6, alignSelf: "flex-start", maxWidth: "100%", paddingVertical: 3, paddingHorizontal: 9, borderRadius: 12, backgroundColor: "rgba(10,10,10,0.5)" },
  systemAvatar: { width: 16, height: 16, borderRadius: 8, backgroundColor: "#3F3F46" },
  systemDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: ACCENT },
  systemText: { color: "#FFFFFF", fontSize: 12.5, lineHeight: 17, fontWeight: "600", flexShrink: 1 },
  systemUser: { color: "#FFFFFF", fontWeight: "800" },
  unreadPill: { position: "absolute", alignSelf: "center", bottom: 4, flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 12, height: 30, borderRadius: 15, backgroundColor: ACCENT },
  unreadText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  emptyPill: { alignSelf: "flex-start", paddingHorizontal: 12, paddingVertical: 6, borderRadius: 14, backgroundColor: "rgba(10,10,10,0.35)" },
  emptyText: { color: "rgba(255,255,255,0.7)", fontSize: 12, fontWeight: "600" },
  composer: { flexDirection: "row", alignItems: "center", gap: 8, minHeight: 46, paddingLeft: 16, paddingRight: 6, borderRadius: 23, backgroundColor: "rgba(10,10,10,0.55)", borderWidth: 1, borderColor: "rgba(255,255,255,0.16)" },
  input: { flex: 1, color: "#FFFFFF", fontSize: 14.5, fontWeight: "500", paddingVertical: 0, minHeight: 40 },
  send: { width: 36, height: 36, borderRadius: 18, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
});
