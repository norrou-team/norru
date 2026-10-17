import React, { useEffect, useMemo, useState } from "react";
import { Modal, Pressable, StyleSheet, Text, View } from "react-native";
import { Picker } from "@react-native-picker/picker";

type Props = {
  label: string;
  value?: string;
  onChange: (value: string) => void;
  textColor: string;
  mutedColor: string;
  backgroundColor: string;
  borderColor: string;
  accentColor?: string;
  placeholder?: string;
};

function pad(value: number) {
  return String(value).padStart(2, "0");
}

function formatStoredDate(year: number, month: number, day: number) {
  return `${year}-${pad(month)}-${pad(day)}`;
}

function formatDisplayDate(value?: string) {
  const raw = String(value || "").trim();
  if (!raw) return "";
  const match = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (!match) return raw;
  return `${match[3]}/${match[2]}/${match[1]}`;
}

function parseStoredDate(value?: string) {
  const raw = String(value || "").trim();
  const now = new Date();
  const fallback = { year: now.getFullYear() - 18, month: 1, day: 1 };
  if (!raw) return fallback;
  const match = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (!match) return fallback;
  const year = Number(match[1]);
  const month = Number(match[2]);
  const day = Number(match[3]);
  if (!Number.isFinite(year) || !Number.isFinite(month) || !Number.isFinite(day)) return fallback;
  return { year, month, day };
}

function getDaysInMonth(year: number, month: number) {
  return new Date(year, month, 0).getDate();
}

export default function DateInputField({
  label,
  value,
  onChange,
  textColor,
  mutedColor,
  backgroundColor,
  borderColor,
  accentColor = "#C8441A",
  placeholder = "Selectionner une date",
}: Props) {
  const parsed = useMemo(() => parseStoredDate(value), [value]);
  const [open, setOpen] = useState(false);
  const [year, setYear] = useState(parsed.year);
  const [month, setMonth] = useState(parsed.month);
  const [day, setDay] = useState(parsed.day);

  useEffect(() => {
    setYear(parsed.year);
    setMonth(parsed.month);
    setDay(parsed.day);
  }, [parsed.day, parsed.month, parsed.year]);

  useEffect(() => {
    const maxDay = getDaysInMonth(year, month);
    if (day > maxDay) setDay(maxDay);
  }, [day, month, year]);

  const styles = useMemo(
    () =>
      makeStyles({
        textColor,
        mutedColor,
        backgroundColor,
        borderColor,
        accentColor,
      }),
    [accentColor, backgroundColor, borderColor, mutedColor, textColor]
  );

  const years = useMemo(() => {
    const currentYear = new Date().getFullYear();
    const values: number[] = [];
    for (let y = currentYear; y >= 1900; y -= 1) values.push(y);
    return values;
  }, []);

  const days = useMemo(() => {
    const max = getDaysInMonth(year, month);
    return Array.from({ length: max }, (_, index) => index + 1);
  }, [month, year]);

  const apply = () => {
    onChange(formatStoredDate(year, month, day));
    setOpen(false);
  };

  return (
    <View style={styles.fieldWrap}>
      <Text style={styles.label}>{label}</Text>
      <Pressable accessibilityRole="button" onPress={() => setOpen(true)} style={styles.inputButton}>
        <Text style={value ? styles.inputText : styles.inputPlaceholder}>
          {formatDisplayDate(value) || placeholder}
        </Text>
      </Pressable>

      <Modal transparent visible={open} animationType="fade" onRequestClose={() => setOpen(false)}>
        <View style={styles.overlay}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>{label}</Text>
            <Text style={styles.modalHint}>Choisissez la vraie date de naissance pour les offres anniversaire.</Text>

            <View style={styles.pickerRow}>
              <View style={styles.pickerBox}>
                <Text style={styles.pickerLabel}>Jour</Text>
                <Picker selectedValue={day} onValueChange={(next) => setDay(Number(next))} dropdownIconColor={textColor} style={styles.picker}>
                  {days.map((item) => (
                    <Picker.Item key={`day-${item}`} label={pad(item)} value={item} />
                  ))}
                </Picker>
              </View>
              <View style={styles.pickerBox}>
                <Text style={styles.pickerLabel}>Mois</Text>
                <Picker selectedValue={month} onValueChange={(next) => setMonth(Number(next))} dropdownIconColor={textColor} style={styles.picker}>
                  {Array.from({ length: 12 }, (_, index) => index + 1).map((item) => (
                    <Picker.Item key={`month-${item}`} label={pad(item)} value={item} />
                  ))}
                </Picker>
              </View>
              <View style={styles.pickerBox}>
                <Text style={styles.pickerLabel}>Annee</Text>
                <Picker selectedValue={year} onValueChange={(next) => setYear(Number(next))} dropdownIconColor={textColor} style={styles.picker}>
                  {years.map((item) => (
                    <Picker.Item key={`year-${item}`} label={String(item)} value={item} />
                  ))}
                </Picker>
              </View>
            </View>

            <View style={styles.actions}>
              <Pressable accessibilityRole="button" onPress={() => setOpen(false)} style={styles.secondaryButton}>
                <Text style={styles.secondaryText}>Annuler</Text>
              </Pressable>
              <Pressable accessibilityRole="button" onPress={apply} style={styles.primaryButton}>
                <Text style={styles.primaryText}>Valider</Text>
              </Pressable>
            </View>
          </View>
        </View>
      </Modal>
    </View>
  );
}

function makeStyles({
  textColor,
  mutedColor,
  backgroundColor,
  borderColor,
  accentColor,
}: {
  textColor: string;
  mutedColor: string;
  backgroundColor: string;
  borderColor: string;
  accentColor: string;
}) {
  return StyleSheet.create({
    fieldWrap: { gap: 5 },
    label: { color: textColor, fontSize: 11, fontWeight: "900" },
    inputButton: {
      minHeight: 42,
      borderRadius: 13,
      paddingHorizontal: 12,
      alignItems: "flex-start",
      justifyContent: "center",
      backgroundColor,
      borderWidth: 1,
      borderColor,
    },
    inputText: { color: textColor, fontSize: 12.5, fontWeight: "700" },
    inputPlaceholder: { color: mutedColor, fontSize: 12.5, fontWeight: "700" },
    overlay: {
      flex: 1,
      alignItems: "center",
      justifyContent: "center",
      padding: 18,
      backgroundColor: "rgba(3,1,12,0.72)",
    },
    modalCard: {
      width: "100%",
      maxWidth: 460,
      gap: 12,
      padding: 16,
      borderRadius: 22,
      backgroundColor,
      borderWidth: 1,
      borderColor,
    },
    modalTitle: { color: textColor, fontSize: 18, fontWeight: "900" },
    modalHint: { color: mutedColor, fontSize: 12.5, lineHeight: 18, fontWeight: "700" },
    pickerRow: { flexDirection: "row", gap: 8 },
    pickerBox: {
      flex: 1,
      gap: 6,
      padding: 10,
      borderRadius: 16,
      backgroundColor,
      borderWidth: 1,
      borderColor,
    },
    pickerLabel: { color: mutedColor, fontSize: 10.5, fontWeight: "800" },
    picker: { color: textColor, minHeight: 44 },
    actions: { flexDirection: "row", gap: 10, marginTop: 4 },
    secondaryButton: {
      flex: 1,
      minHeight: 42,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor,
      borderWidth: 1,
      borderColor,
    },
    secondaryText: { color: textColor, fontSize: 12, fontWeight: "900" },
    primaryButton: {
      flex: 1,
      minHeight: 42,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: accentColor,
    },
    primaryText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  });
}
