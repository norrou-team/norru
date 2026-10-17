import React, { useMemo } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Pressable, StyleSheet, Switch, Text, TextInput, View, type StyleProp, type TextInputProps, type ViewStyle } from "react-native";

import { useTheme } from "../../context/ThemeContext";

/** Palette unique de l'espace fournisseur : neutre + un seul accent. */
export function vendorPalette(isDark: boolean) {
  return {
    isDark,
    bg: isDark ? "#0A0A0A" : "#FFFFFF",
    card: isDark ? "#161616" : "#F6F6F6",
    raised: isDark ? "#1F1F1F" : "#EEEEEF",
    border: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)",
    text: isDark ? "#FAFAFA" : "#141414",
    muted: isDark ? "#A3A3A3" : "#6B6B6B",
    accent: "#C8441A",
    onInk: isDark ? "#141414" : "#FFFFFF",
    ink: isDark ? "#FAFAFA" : "#141414",
    ok: "#15803D",
    danger: "#B91C1C",
  };
}

export type VendorPalette = ReturnType<typeof vendorPalette>;

export function useVendorPalette() {
  const { mode } = useTheme();
  return useMemo(() => vendorPalette(mode === "dark"), [mode]);
}

function makeUi(p: VendorPalette) {
  // Gabarit compact : contrôles de 32 à 40 px, textes de 11,5 à 14 px.
  return StyleSheet.create({
    tabs: { flexDirection: "row", backgroundColor: p.card, borderRadius: 12, padding: 3, borderWidth: 1, borderColor: p.border },
    tab: { flex: 1, height: 32, borderRadius: 9, alignItems: "center", justifyContent: "center", paddingHorizontal: 4 },
    tabOn: { backgroundColor: p.ink },
    tabText: { color: p.muted, fontSize: 12.5, fontWeight: "800" },
    tabTextOn: { color: p.onInk },
    card: { backgroundColor: p.card, borderRadius: 14, padding: 12, gap: 9, borderWidth: 1, borderColor: p.border },
    title: { color: p.text, fontSize: 14, fontWeight: "900" },
    hint: { color: p.muted, fontSize: 11.5, lineHeight: 16 },
    label: { color: p.text, fontSize: 12, fontWeight: "800", marginBottom: 4 },
    input: { minHeight: 40, borderRadius: 10, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border, paddingHorizontal: 11, color: p.text, fontSize: 13.5 },
    inputMulti: { minHeight: 76, paddingTop: 10, textAlignVertical: "top" },
    row: { flexDirection: "row", alignItems: "center", gap: 10, minHeight: 42 },
    rowText: { flex: 1, color: p.text, fontSize: 13.5, fontWeight: "700" },
    rowValue: { color: p.muted, fontSize: 12.5, maxWidth: "50%" },
    btn: { minHeight: 42, borderRadius: 21, backgroundColor: p.accent, alignItems: "center", justifyContent: "center", flexDirection: "row", gap: 7, paddingHorizontal: 18 },
    btnText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
    btnGhost: { backgroundColor: "transparent", borderWidth: 1, borderColor: p.ink },
    btnGhostText: { color: p.text },
    btnDanger: { backgroundColor: "transparent", borderWidth: 1, borderColor: p.danger },
    switchRow: { flexDirection: "row", alignItems: "center", gap: 10, minHeight: 44 },
    switchTitle: { color: p.text, fontSize: 13.5, fontWeight: "800" },
    switchSub: { color: p.muted, fontSize: 11.5, marginTop: 1, lineHeight: 15 },
    sep: { height: StyleSheet.hairlineWidth, backgroundColor: p.border },
    chip: { height: 32, paddingHorizontal: 13, borderRadius: 16, borderWidth: 1, borderColor: p.border, backgroundColor: p.card, alignItems: "center", justifyContent: "center" },
    chipOn: { backgroundColor: p.ink, borderColor: p.ink },
    chipText: { color: p.text, fontSize: 12.5, fontWeight: "800" },
    chipTextOn: { color: p.onInk },
    notice: { backgroundColor: p.card, borderRadius: 12, padding: 11, borderWidth: 1, borderColor: p.border },
    noticeText: { color: p.text, fontSize: 12.5, fontWeight: "700" },
  });
}

export function useVendorUi() {
  const p = useVendorPalette();
  const ui = useMemo(() => makeUi(p), [p]);
  return { p, ui };
}

export function VTabs<T extends string>({ items, value, onChange }: { items: Array<{ key: T; label: string }>; value: T; onChange: (key: T) => void }) {
  const { ui } = useVendorUi();
  return (
    <View style={ui.tabs}>
      {items.map((it) => (
        <Pressable key={it.key} accessibilityRole="tab" accessibilityState={{ selected: value === it.key }} onPress={() => onChange(it.key)} style={[ui.tab, value === it.key && ui.tabOn]}>
          <Text style={[ui.tabText, value === it.key && ui.tabTextOn]} numberOfLines={1}>{it.label}</Text>
        </Pressable>
      ))}
    </View>
  );
}

export function VCard({ title, hint, children, style }: { title?: string; hint?: string; children: React.ReactNode; style?: StyleProp<ViewStyle> }) {
  const { ui } = useVendorUi();
  return (
    <View style={[ui.card, style]}>
      {title ? <Text style={ui.title}>{title}</Text> : null}
      {hint ? <Text style={ui.hint}>{hint}</Text> : null}
      {children}
    </View>
  );
}

export function VField({ label, hint, multiline, style, ...rest }: TextInputProps & { label: string; hint?: string }) {
  const { p, ui } = useVendorUi();
  return (
    <View>
      <Text style={ui.label}>{label}</Text>
      <TextInput placeholderTextColor={p.muted} multiline={multiline} style={[ui.input, multiline && ui.inputMulti, style]} {...rest} />
      {hint ? <Text style={[ui.hint, { marginTop: 4 }]}>{hint}</Text> : null}
    </View>
  );
}

export function VRow({ icon, label, value, onPress, danger }: { icon?: keyof typeof Ionicons.glyphMap; label: string; value?: string; onPress?: () => void; danger?: boolean }) {
  const { p, ui } = useVendorUi();
  return (
    <Pressable accessibilityRole="button" disabled={!onPress} onPress={onPress} style={ui.row}>
      {icon ? <Ionicons name={icon} size={18} color={danger ? p.danger : p.text} /> : null}
      <Text style={[ui.rowText, danger && { color: p.danger }]}>{label}</Text>
      {value ? <Text style={ui.rowValue} numberOfLines={1}>{value}</Text> : null}
      {onPress ? <Ionicons name="chevron-forward" size={15} color={p.muted} /> : null}
    </Pressable>
  );
}

export function VSwitchRow({ title, sub, value, onChange, disabled }: { title: string; sub?: string; value: boolean; onChange: (v: boolean) => void; disabled?: boolean }) {
  const { p, ui } = useVendorUi();
  return (
    <View style={ui.switchRow}>
      <View style={{ flex: 1 }}>
        <Text style={ui.switchTitle}>{title}</Text>
        {sub ? <Text style={ui.switchSub}>{sub}</Text> : null}
      </View>
      <Switch value={value} disabled={disabled} onValueChange={onChange} trackColor={{ false: p.isDark ? "#3A3A3A" : "#D6D3CC", true: p.accent }} thumbColor="#FFFFFF" />
    </View>
  );
}

export function VButton({ label, onPress, busy, kind = "primary", icon, disabled }: { label: string; onPress: () => void; busy?: boolean; kind?: "primary" | "ghost" | "danger"; icon?: keyof typeof Ionicons.glyphMap; disabled?: boolean }) {
  const { p, ui } = useVendorUi();
  const color = kind === "primary" ? "#FFFFFF" : kind === "danger" ? p.danger : p.text;
  return (
    <Pressable accessibilityRole="button" disabled={busy || disabled} onPress={onPress} style={[ui.btn, kind === "ghost" && ui.btnGhost, kind === "danger" && ui.btnDanger, (busy || disabled) && { opacity: 0.6 }]}>
      {busy ? <ActivityIndicator color={color} /> : icon ? <Ionicons name={icon} size={16} color={color} /> : null}
      <Text style={[ui.btnText, { color }]}>{label}</Text>
    </Pressable>
  );
}

export function VChips<T extends string>({ items, value, onChange }: { items: Array<{ key: T; label: string }>; value: T; onChange: (key: T) => void }) {
  const { ui } = useVendorUi();
  return (
    <View style={{ flexDirection: "row", flexWrap: "wrap", gap: 6 }}>
      {items.map((it) => (
        <Pressable key={it.key} accessibilityRole="button" accessibilityState={{ selected: value === it.key }} onPress={() => onChange(it.key)} style={[ui.chip, value === it.key && ui.chipOn]}>
          <Text style={[ui.chipText, value === it.key && ui.chipTextOn]}>{it.label}</Text>
        </Pressable>
      ))}
    </View>
  );
}

export function VNotice({ text, onPress }: { text: string; onPress?: () => void }) {
  const { ui } = useVendorUi();
  return (
    <Pressable onPress={onPress} style={ui.notice}>
      <Text style={ui.noticeText}>{text}</Text>
    </Pressable>
  );
}

export function VSep() {
  const { ui } = useVendorUi();
  return <View style={ui.sep} />;
}
