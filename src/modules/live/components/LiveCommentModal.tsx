import React, { memo, useCallback, useEffect, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { KeyboardAvoidingView, Modal, Pressable, StyleSheet, Text, TextInput, View, type StyleProp, type ViewStyle } from "react-native";

const ACCENT = "#C8441A";
const QUICK = ["❤️", "🔥", "😍", "👏", "😂", "🙏", "💯", "🛍️"];

type LauncherProps = {
  placeholder: string;
  disabled?: boolean;
  onOpen: () => void;
  right?: React.ReactNode;
  style?: StyleProp<ViewStyle>;
};

/** Barre « Ajouter un commentaire… » du live : un simple bouton, la saisie se fait dans LiveCommentModal. */
export const LiveCommentLauncher = memo(function LiveCommentLauncher({ placeholder, disabled, onOpen, right, style }: LauncherProps) {
  return (
    <View style={[styles.launcher, style]}>
      <Pressable accessibilityRole="button" accessibilityLabel={placeholder} disabled={disabled} onPress={onOpen} style={styles.launcherTap}>
        <Ionicons name="chatbubble-ellipses-outline" size={16} color="rgba(255,255,255,0.7)" />
        <Text style={styles.launcherText} numberOfLines={1}>{placeholder}</Text>
      </Pressable>
      {right ?? null}
    </View>
  );
});

type ModalProps = {
  visible: boolean;
  placeholder?: string;
  onClose: () => void;
  onSend: (text: string) => void;
  /** Texte de départ (ex. « @Marie » quand l'animateur répond à une question). */
  initialText?: string;
};

/**
 * Saisie d'un commentaire, façon TikTok : une fenêtre plein écran (barres système comprises) dont la barre de saisie
 * reste collée juste au-dessus du clavier. KeyboardAvoidingView recalcule sa place à chaque changement de taille :
 * ni saut vers le haut, ni retombée, quel que soit le réglage clavier d'Android (edge-to-edge ou redimensionnement).
 */
function LiveCommentModalBase({ visible, placeholder = "Ajouter un commentaire…", onClose, onSend, initialText }: ModalProps) {
  const [draft, setDraft] = useState("");
  const inputRef = useRef<TextInput | null>(null);

  useEffect(() => {
    if (!visible) return;
    if (initialText) setDraft(initialText);
    // Android n'ouvre pas toujours le clavier avec autoFocus dans une fenêtre qui s'affiche : focus explicite.
    const t = setTimeout(() => inputRef.current?.focus(), 120);
    return () => clearTimeout(t);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [visible]);

  const send = useCallback((text?: string) => {
    const value = (text ?? draft).trim();
    if (!value) return;
    onSend(value);
    if (text === undefined) setDraft("");
  }, [draft, onSend]);

  return (
    <Modal hardwareAccelerated visible={visible} transparent animationType="fade" statusBarTranslucent navigationBarTranslucent onRequestClose={onClose}>
      <KeyboardAvoidingView behavior="padding" style={styles.root}>
        <Pressable accessibilityLabel="Fermer" style={styles.shade} onPress={onClose} />
        <View style={styles.bar}>
          <View style={styles.quickRow}>
            {QUICK.map((e) => (
              <Pressable key={e} accessibilityRole="button" accessibilityLabel={`Envoyer ${e}`} onPress={() => { send(e); onClose(); }} hitSlop={4} style={styles.quick}>
                <Text style={styles.quickText}>{e}</Text>
              </Pressable>
            ))}
          </View>
          <View style={styles.inputRow}>
            <TextInput
              ref={inputRef}
              value={draft}
              onChangeText={setDraft}
              placeholder={placeholder}
              placeholderTextColor="#8A8A8E"
              style={styles.input}
              maxLength={240}
              returnKeyType="send"
              blurOnSubmit={false}
              onSubmitEditing={() => send()}
            />
            <Pressable accessibilityRole="button" accessibilityLabel="Envoyer" disabled={!draft.trim()} onPress={() => send()} style={[styles.send, !draft.trim() && { opacity: 0.35 }]}>
              <Ionicons name="arrow-up" size={17} color="#FFFFFF" />
            </Pressable>
          </View>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

export const LiveCommentModal = memo(LiveCommentModalBase);

const styles = StyleSheet.create({
  launcher: { flexDirection: "row", alignItems: "center", gap: 6, height: 42, paddingLeft: 4, paddingRight: 4, borderRadius: 21, backgroundColor: "rgba(10,10,10,0.5)", borderWidth: 1, borderColor: "rgba(255,255,255,0.14)" },
  launcherTap: { flex: 1, flexDirection: "row", alignItems: "center", gap: 8, height: 42, paddingLeft: 12 },
  launcherText: { flex: 1, color: "rgba(255,255,255,0.65)", fontSize: 13.5, fontWeight: "500" },
  root: { flex: 1, justifyContent: "flex-end" },
  shade: { flex: 1, backgroundColor: "rgba(0,0,0,0.3)" },
  bar: { backgroundColor: "#FFFFFF", paddingHorizontal: 10, paddingTop: 8, paddingBottom: 8, gap: 8, borderTopLeftRadius: 14, borderTopRightRadius: 14 },
  quickRow: { flexDirection: "row", justifyContent: "space-between", paddingHorizontal: 4 },
  quick: { width: 34, height: 30, alignItems: "center", justifyContent: "center" },
  quickText: { fontSize: 20 },
  inputRow: { flexDirection: "row", alignItems: "center", gap: 8 },
  input: { flex: 1, height: 40, borderRadius: 20, backgroundColor: "#F1F1F3", paddingHorizontal: 14, color: "#141414", fontSize: 14.5 },
  send: { width: 38, height: 38, borderRadius: 19, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
});
