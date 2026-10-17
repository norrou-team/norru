import React from "react";
import { Ionicons } from "@expo/vector-icons";
import { Pressable, ScrollView, StyleSheet, Text, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { useTheme } from "../context/ThemeContext";

type Props = {
  onBack?: () => void;
};

export default function TermsScreen({ onBack }: Props) {
  const { mode } = useTheme();
  const dark = mode === "dark";
  const styles = makeStyles(dark);
  return (
    <SafeAreaView style={styles.root}>
      <View style={styles.topBar}>
        <Pressable accessibilityRole="button" onPress={onBack} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={20} color={styles._text} />
        </Pressable>
        <Text style={styles.topTitle}>Conditions d'utilisation</Text>
        <View style={styles.iconBtn} />
      </View>
      <ScrollView contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        <View style={styles.hero}>
          <View style={styles.heroIcon}>
            <Ionicons name="document-text-outline" size={28} color="#FFFFFF" />
          </View>
          <Text style={styles.heroTitle}>Un cadre clair pour acheter, vendre et échanger</Text>
          <Text style={styles.heroText}>
            Ces conditions résument les règles principales de NOURU. Elles devront être validées par un juriste avant la publication officielle sur les stores.
          </Text>
        </View>
        <TermsBlock title="Comptes" text="Un compte NOURU permet d'acheter, suivre des boutiques, participer aux lives, recevoir des messages et gérer ses commandes. Les fournisseurs peuvent créer une boutique, publier des produits et gérer leurs ventes après validation des informations nécessaires." styles={styles} />
        <TermsBlock title="Commandes et stock" text="Lorsqu'une commande est créée, le stock est réservé pour une durée limitée. Si le paiement échoue, est annulé ou expire, le stock, les coupons et les points de fidélité réservés sont restaurés automatiquement." styles={styles} />
        <TermsBlock title="Paiement" text="Les paiements sont traités par les prestataires configurés pour NOURU, notamment MaxiCash et Flutterwave lorsque leurs identifiants de production sont actifs. Les frais, devises et confirmations sont affichés avant validation." styles={styles} />
        <TermsBlock title="Livraison" text="Chaque boutique définit ses zones de livraison et ses frais. En commande multi-boutiques, les frais sont calculés séparément pour chaque boutique puis regroupés dans le récapitulatif final." styles={styles} />
        <TermsBlock title="Retours et remboursements" text="Les demandes de retour ou remboursement doivent être créées depuis la commande concernée. NOURU conserve l'historique pour la boutique, le client et l'équipe d'administration." styles={styles} />
        <TermsBlock title="Messagerie et contenus" text="Les messages, avis, médias et publications doivent rester conformes à la loi, aux règles de marketplace et au respect des autres utilisateurs. Les abus peuvent entraîner une suspension." styles={styles} />
      </ScrollView>
    </SafeAreaView>
  );
}

function TermsBlock({ title, text, styles }: { title: string; text: string; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.card}>
      <View style={styles.cardHeader}>
        <Ionicons name="checkmark-done-circle-outline" size={18} color="#C8441A" />
        <Text style={styles.sectionTitle}>{title}</Text>
      </View>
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
    hero: { backgroundColor: card, borderRadius: 18, padding: 16, borderWidth: 1, borderColor: dark ? "rgba(148,163,184,0.18)" : "#E5E7EB", gap: 10 },
    heroIcon: { width: 54, height: 54, borderRadius: 18, alignItems: "center", justifyContent: "center", backgroundColor: "#C8441A" },
    heroTitle: { color: text, fontSize: 20, fontWeight: "900" },
    heroText: { color: muted, fontSize: 13, lineHeight: 20 },
    card: { backgroundColor: card, borderRadius: 16, padding: 14, borderWidth: 1, borderColor: dark ? "rgba(148,163,184,0.16)" : "#E5E7EB", gap: 8 },
    cardHeader: { flexDirection: "row", alignItems: "center", gap: 8 },
    sectionTitle: { color: text, fontSize: 14, fontWeight: "900" },
    body: { color: muted, fontSize: 12.5, lineHeight: 19 },
  });
  return { ...sheet, _text: text };
}
