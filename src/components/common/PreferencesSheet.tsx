import { Ionicons } from "@expo/vector-icons";
import React from "react";
import { Modal, Pressable, StyleSheet, Switch, Text, View } from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { DISPLAY_CURRENCY_OPTIONS, useCurrency } from "../../context/CurrencyContext";
import { useI18n } from "../../context/I18nContext";
import { useTheme } from "../../context/ThemeContext";
import { languageMeta, type LanguageCode } from "../../i18n/translations";

const LANGS: LanguageCode[] = ["fr", "en", "ln", "sw", "zh"];

/** Feuille « Préférences » partagée : langue, devise (USD / CDF) et mode sombre. */
export default function PreferencesSheet({ visible, onClose }: { visible: boolean; onClose: () => void }) {
  const insets = useSafeAreaInsets();
  const { mode, toggleMode } = useTheme();
  const { language, setLanguage } = useI18n();
  const { displayCurrency, setDisplayCurrency } = useCurrency();
  const isDark = mode === "dark";
  const P = isDark
    ? { bg: "#161616", text: "#FAFAFA", muted: "#A3A3A3", chip: "#262626", border: "rgba(255,255,255,0.1)" }
    : { bg: "#FFFFFF", text: "#141414", muted: "#6B6B6B", chip: "#F1F1F2", border: "rgba(0,0,0,0.08)" };

  const Chip = ({ label, active, onPress }: { label: string; active: boolean; onPress: () => void }) => (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ selected: active }}
      onPress={onPress}
      style={[st.chip, { backgroundColor: active ? "#141414" : P.chip, borderColor: active ? "#141414" : P.border }, active && isDark ? { backgroundColor: "#FAFAFA", borderColor: "#FAFAFA" } : null]}
    >
      <Text style={[st.chipTxt, { color: active ? (isDark ? "#141414" : "#FFFFFF") : P.text }]}>{label}</Text>
    </Pressable>
  );

  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <Pressable style={st.backdrop} onPress={onClose}>
        <Pressable style={[st.sheet, { backgroundColor: P.bg, paddingBottom: 22 + insets.bottom }]} onPress={() => undefined}>
          <View style={[st.grabber, { backgroundColor: P.chip }]} />
          <Text style={[st.title, { color: P.text }]}>Préférences</Text>

          <Text style={[st.label, { color: P.muted }]}>Langue</Text>
          <View style={st.wrap}>
            {LANGS.map((code) => (
              <Chip key={code} label={languageMeta[code].name} active={language === code} onPress={() => setLanguage(code)} />
            ))}
          </View>

          <Text style={[st.label, { color: P.muted }]}>Devise d'affichage</Text>
          <View style={st.wrap}>
            {DISPLAY_CURRENCY_OPTIONS.map((opt) => (
              <Chip key={opt.code} label={`${opt.code} · ${opt.label}`} active={displayCurrency === opt.code} onPress={() => setDisplayCurrency(opt.code)} />
            ))}
          </View>

          <View style={[st.row, { borderTopColor: P.border }]}>
            <Ionicons name={isDark ? "moon" : "sunny-outline"} size={18} color={P.text} />
            <Text style={[st.rowTxt, { color: P.text }]}>Mode sombre</Text>
            <Switch value={isDark} onValueChange={toggleMode} trackColor={{ false: "#D4D4D4", true: "#C8441A" }} thumbColor="#FFFFFF" />
          </View>
        </Pressable>
      </Pressable>
    </Modal>
  );
}

const st = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.45)", justifyContent: "flex-end" },
  sheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, paddingHorizontal: 18, paddingTop: 10 },
  grabber: { alignSelf: "center", width: 38, height: 4, borderRadius: 2, marginBottom: 12 },
  title: { fontSize: 17, fontWeight: "900", marginBottom: 6 },
  label: { fontSize: 12, fontWeight: "700", marginTop: 14, marginBottom: 8, textTransform: "uppercase", letterSpacing: 0.6 },
  wrap: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
  chip: { height: 36, paddingHorizontal: 14, borderRadius: 18, borderWidth: 1, justifyContent: "center" },
  chipTxt: { fontSize: 13, fontWeight: "800" },
  row: { flexDirection: "row", alignItems: "center", gap: 10, marginTop: 18, paddingTop: 14, borderTopWidth: 1 },
  rowTxt: { flex: 1, fontSize: 14.5, fontWeight: "700" },
});
