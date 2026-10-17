import React from "react";
import { Ionicons } from "@expo/vector-icons";
import { Pressable, ScrollView, StyleSheet, Text, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { useTheme } from "../context/ThemeContext";

type Props = {
  onBack?: () => void;
};

export default function PrivacyPolicyScreen({ onBack }: Props) {
  const { mode } = useTheme();
  const dark = mode === "dark";
  const styles = makeStyles(dark);
  return (
    <SafeAreaView style={styles.root}>
      <View style={styles.topBar}>
        <Pressable accessibilityRole="button" onPress={onBack} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={20} color={styles._text} />
        </Pressable>
        <Text style={styles.topTitle}>Politique de confidentialité</Text>
        <View style={styles.iconBtn} />
      </View>
      <ScrollView contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        <View style={styles.hero}>
          <View style={styles.heroIcon}>
            <Ionicons name="shield-checkmark-outline" size={28} color="#FFFFFF" />
          </View>
          <Text style={styles.heroTitle}>Vos données restent sous contrôle</Text>
          <Text style={styles.heroText}>
            NOURU collecte uniquement les informations nécessaires pour sécuriser votre compte,
            traiter vos commandes, améliorer les recommandations et protéger les échanges entre clients et boutiques.
          </Text>
        </View>
        <LegalSection title="Données collectées" items={[
          "Informations de compte : nom, e-mail, téléphone, photo et rôle.",
          "Données de commande : panier, livraison, paiement, factures et remboursements.",
          "Activité marketplace : favoris, boutiques suivies, produits consultés, lives, messages et avis.",
          "Données techniques : appareil, session, adresse IP approximative et jetons de notification.",
        ]} styles={styles} />
        <LegalSection title="Utilisation" items={[
          "Authentifier l'utilisateur et empêcher les accès non autorisés.",
          "Créer les commandes, réserver le stock, calculer la livraison et confirmer les paiements.",
          "Personnaliser l'accueil, la recherche, les offres, les coupons et les recommandations.",
          "Envoyer des notifications utiles : commande, message, live, sécurité et promotions acceptées.",
        ]} styles={styles} />
        <LegalSection title="Sécurité" items={[
          "Les sessions utilisent un identifiant sécurisé, JWT et refresh token lorsque disponibles.",
          "Les paiements sont délégués aux prestataires de paiement. NOURU ne stocke pas les numéros de carte.",
          "Les uploads et accès sensibles doivent être validés côté serveur avant production.",
        ]} styles={styles} />
        <LegalSection title="Vos droits" items={[
          "Modifier vos informations dans le profil.",
          "Désactiver les notifications non essentielles.",
          "Demander la suppression ou l'anonymisation de votre compte.",
          "Demander l'export ou la correction des données nécessaires à vos commandes.",
        ]} styles={styles} />
      </ScrollView>
    </SafeAreaView>
  );
}

function LegalSection({ title, items, styles }: { title: string; items: string[]; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.card}>
      <Text style={styles.sectionTitle}>{title}</Text>
      {items.map((item) => (
        <View key={item} style={styles.row}>
          <Ionicons name="checkmark-circle-outline" size={16} color="#C8441A" />
          <Text style={styles.body}>{item}</Text>
        </View>
      ))}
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
    card: { backgroundColor: card, borderRadius: 16, padding: 14, borderWidth: 1, borderColor: dark ? "rgba(148,163,184,0.16)" : "#E5E7EB", gap: 10 },
    sectionTitle: { color: text, fontSize: 14, fontWeight: "900" },
    row: { flexDirection: "row", gap: 9, alignItems: "flex-start" },
    body: { flex: 1, color: muted, fontSize: 12.5, lineHeight: 18 },
  });
  return { ...sheet, _text: text };
}
