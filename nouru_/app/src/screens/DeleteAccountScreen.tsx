import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Alert, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";
import { useTheme } from "../context/ThemeContext";

type Props = {
  onBack?: () => void;
};

type DeleteResponse = {
  success?: boolean;
  error?: string;
  message?: string;
  deleted_at?: string;
};

export default function DeleteAccountScreen({ onBack }: Props) {
  const { mode } = useTheme();
  const { sessionId, jwt, logout } = useAuth();
  const dark = mode === "dark";
  const styles = useMemo(() => makeStyles(dark), [dark]);
  const [reason, setReason] = useState("");
  const [confirmation, setConfirmation] = useState("");
  const [loading, setLoading] = useState(false);

  const canSubmit = confirmation.trim().toUpperCase() === "SUPPRIMER" && !!sessionId && !loading;

  const submit = async () => {
    if (!canSubmit) return;
    Alert.alert(
      "Supprimer le compte",
      "Cette action désactive votre compte et ferme vos sessions. Les commandes, factures et obligations légales restent conservées dans l'historique sécurisé.",
      [
        { text: "Annuler", style: "cancel" },
        {
          text: "Confirmer",
          style: "destructive",
          onPress: () => {
            void (async () => {
              setLoading(true);
              try {
                const res = await apiPostJson<DeleteResponse>(
                  endpoints.profile.deleteAccount.path,
                  { confirmation: "SUPPRIMER", reason },
                  { sessionId, jwt, timeoutMs: 12000 }
                );
                if (!res.ok || !res.data?.success) {
                  Alert.alert("Suppression impossible", (res.ok ? res.data?.error : res.error) || "Veuillez réessayer plus tard.");
                  return;
                }
                Alert.alert("Compte désactivé", res.data.message || "Votre compte NOURU a été désactivé.", [
                  { text: "OK", onPress: () => { void logout(); } },
                ]);
              } finally {
                setLoading(false);
              }
            })();
          },
        },
      ]
    );
  };

  return (
    <SafeAreaView style={styles.root}>
      <View style={styles.topBar}>
        <Pressable accessibilityRole="button" onPress={onBack} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={20} color={styles._text} />
        </Pressable>
        <Text style={styles.topTitle}>Supprimer mon compte</Text>
        <View style={styles.iconBtn} />
      </View>
      <ScrollView contentContainerStyle={styles.scroll} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
        <View style={styles.warningCard}>
          <View style={styles.warningIcon}>
            <Ionicons name="alert-circle-outline" size={30} color="#FFFFFF" />
          </View>
          <Text style={styles.heroTitle}>Décision sensible</Text>
          <Text style={styles.heroText}>
            La suppression désactive votre accès, révoque vos sessions et masque votre profil public.
            Les traces nécessaires aux commandes, paiements, litiges, factures et obligations légales sont conservées de manière sécurisée.
          </Text>
        </View>

        <View style={styles.card}>
          <Text style={styles.sectionTitle}>Avant de continuer</Text>
          <InfoLine text="Vos commandes et factures restent consultables par l'administration pour conformité." styles={styles} />
          <InfoLine text="Les conversations peuvent être anonymisées mais restent liées aux litiges actifs." styles={styles} />
          <InfoLine text="Vous pouvez contacter le support si vous voulez seulement suspendre les notifications." styles={styles} />
        </View>

        <View style={styles.card}>
          <Text style={styles.label}>Raison optionnelle</Text>
          <TextInput
            value={reason}
            onChangeText={setReason}
            placeholder="Expliquez brièvement ce qui n'a pas fonctionné"
            placeholderTextColor={styles._muted}
            multiline
            style={[styles.input, styles.textArea]}
          />
          <Text style={styles.label}>Tapez SUPPRIMER pour confirmer</Text>
          <TextInput
            value={confirmation}
            onChangeText={setConfirmation}
            autoCapitalize="characters"
            placeholder="SUPPRIMER"
            placeholderTextColor={styles._muted}
            style={styles.input}
          />
          <Pressable accessibilityRole="button" disabled={!canSubmit} onPress={submit} style={[styles.deleteBtn, !canSubmit && styles.disabledBtn]}>
            {loading ? <ActivityIndicator color="#FFFFFF" /> : <Text style={styles.deleteText}>Désactiver mon compte</Text>}
          </Pressable>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

function InfoLine({ text, styles }: { text: string; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.infoRow}>
      <Ionicons name="information-circle-outline" size={16} color="#A855F7" />
      <Text style={styles.body}>{text}</Text>
    </View>
  );
}

function makeStyles(dark: boolean) {
  const bg = dark ? "#070A12" : "#F7F7FB";
  const card = dark ? "rgba(15,23,42,0.92)" : "#FFFFFF";
  const text = dark ? "#F8FAFC" : "#111827";
  const muted = dark ? "#A1A1AA" : "#6B7280";
  const sheet = StyleSheet.create({
    root: { flex: 1, backgroundColor: bg },
    topBar: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 16, paddingVertical: 10 },
    iconBtn: { width: 38, height: 38, borderRadius: 14, alignItems: "center", justifyContent: "center", backgroundColor: dark ? "rgba(255,255,255,0.06)" : "#FFFFFF" },
    topTitle: { color: text, fontWeight: "900", fontSize: 15 },
    scroll: { padding: 16, paddingBottom: 40, gap: 12 },
    warningCard: { backgroundColor: dark ? "rgba(127,29,29,0.24)" : "#FEF2F2", borderRadius: 18, padding: 16, borderWidth: 1, borderColor: "rgba(239,68,68,0.35)", gap: 10 },
    warningIcon: { width: 54, height: 54, borderRadius: 18, alignItems: "center", justifyContent: "center", backgroundColor: "#EF4444" },
    heroTitle: { color: text, fontSize: 20, fontWeight: "900" },
    heroText: { color: muted, fontSize: 13, lineHeight: 20 },
    card: { backgroundColor: card, borderRadius: 16, padding: 14, borderWidth: 1, borderColor: dark ? "rgba(148,163,184,0.16)" : "#E5E7EB", gap: 10 },
    sectionTitle: { color: text, fontSize: 14, fontWeight: "900" },
    infoRow: { flexDirection: "row", gap: 9, alignItems: "flex-start" },
    body: { flex: 1, color: muted, fontSize: 12.5, lineHeight: 18 },
    label: { color: text, fontSize: 12, fontWeight: "900" },
    input: { minHeight: 46, borderRadius: 14, paddingHorizontal: 13, paddingVertical: 11, color: text, backgroundColor: dark ? "rgba(255,255,255,0.06)" : "#F3F4F6", borderWidth: 1, borderColor: dark ? "rgba(148,163,184,0.16)" : "#E5E7EB", fontSize: 13, fontWeight: "700" },
    textArea: { minHeight: 96, textAlignVertical: "top" },
    deleteBtn: { minHeight: 48, borderRadius: 14, alignItems: "center", justifyContent: "center", backgroundColor: "#EF4444", marginTop: 6 },
    disabledBtn: { opacity: 0.45 },
    deleteText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
  });
  return { ...sheet, _text: text, _muted: muted };
}
