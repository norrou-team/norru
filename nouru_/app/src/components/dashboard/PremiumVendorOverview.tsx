import React, { useMemo } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import {
  ImageBackground,
  Pressable,
  StyleSheet,
  Text,
  useWindowDimensions,
  View,
} from "react-native";

const palette = {
  page: "#070B14",
  surface: "#111827",
  surfaceSoft: "#0E1422",
  accent: "#7C3AED",
  premium: "#EC4899",
  gold: "#D4A017",
  goldSoft: "#F3D27A",
  text: "#F8FAFC",
  muted: "#94A3B8",
  success: "#4ADE80",
  border: "rgba(212,160,23,0.22)",
};

const heroBackground =
  "https://images.unsplash.com/photo-1629198735660-e39ea93f5c18?auto=format&fit=crop&w=1400&q=80";

const topMetrics = [
  { icon: "star", value: "4.9", label: "Note globale" },
  { icon: "chatbubble-ellipses", value: "98%", label: "Taux de reponse" },
  { icon: "cube", value: "2.4K", label: "Produits vendus" },
  { icon: "people", value: "89K", label: "Abonnes" },
  { icon: "cash", value: "1.2ME", label: "Ventes totales" },
] as const;

const dashboardCards = [
  { label: "Ventes totales", value: "1,248,750EUR", delta: "+18.6%", hint: "vs mois dernier" },
  { label: "Commandes", value: "4,921", delta: "+14.2%", hint: "vs mois dernier" },
  { label: "Visiteurs", value: "86,400", delta: "+22.5%", hint: "vs mois dernier" },
  { label: "Taux de conversion", value: "8.64%", delta: "+2.1%", hint: "vs mois dernier" },
] as const;

const shopActions = [
  { icon: "cube-outline", label: "Produits", value: "1,248" },
  { icon: "receipt-outline", label: "Commandes", value: "432" },
  { icon: "radio-outline", label: "Live Shopping", value: "12" },
  { icon: "pricetag-outline", label: "Promotions", value: "8" },
  { icon: "people-outline", label: "Abonnes", value: "89K" },
  { icon: "star-outline", label: "Avis clients", value: "4.9" },
] as const;

const toolLinks = [
  "Ajouter un produit",
  "Gerer les produits",
  "Gestion des stocks",
  "Options de livraison",
  "Coupons & Promotions",
  "Rapports & Analyses",
] as const;

const statusRows = [
  { label: "Verification", value: "Verifie", tone: "success" as const },
  { label: "Boutique", value: "Premium", tone: "gold" as const },
  { label: "Documents", value: "Valides", tone: "success" as const },
  { label: "Paiements", value: "Securises", tone: "success" as const },
] as const;

const radarLabels = [
  "Produits",
  "Livraison",
  "Service",
  "Qualite",
  "Avis clients",
  "Reactivite",
] as const;

type Props = {
  displayName: string;
  boutiqueTag?: string;
};

function getMonogram(name: string) {
  const parts = name
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2);

  if (parts.length === 0) return "NG";
  return parts.map((part) => part[0]?.toUpperCase() ?? "").join("");
}

export default function PremiumVendorOverview({ displayName, boutiqueTag }: Props) {
  const { width } = useWindowDimensions();
  const brandName = displayName && displayName !== "Fournisseur" ? displayName : "NaiGlow Beauty";
  const monogram = useMemo(() => getMonogram(brandName), [brandName]);
  const tag = boutiqueTag?.trim() ? boutiqueTag : "@naiglowbeauty";
  const isCompactLayout = width < 900;

  return (
    <View style={styles.root}>
      <LinearGradient
        colors={["#15110A", "#0C1018", "#05070C"]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.heroShell}
      >
        <ImageBackground source={{ uri: heroBackground }} style={styles.heroBackground} imageStyle={styles.heroBackgroundImage}>
          <View style={styles.heroScrim} />

          <View style={styles.heroTopRow}>
            <View style={styles.heroTimeWrap}>
              <Text style={styles.heroTime}>9:41</Text>
            </View>

            <View style={styles.heroIconRow}>
              <View style={styles.heroIconBtn}>
                <Ionicons name="notifications-outline" size={15} color={palette.text} />
                <View style={styles.heroNotifBadge}>
                  <Text style={styles.heroNotifBadgeText}>12</Text>
                </View>
              </View>
              <View style={styles.heroIconBtn}>
                <Ionicons name="mail-outline" size={15} color={palette.text} />
              </View>
              <View style={styles.heroIconBtn}>
                <Ionicons name="settings-outline" size={15} color={palette.text} />
              </View>
            </View>
          </View>

          <View style={styles.heroContent}>
            <View style={styles.brandSeal}>
              <Text style={styles.brandSealCrown}>♛</Text>
              <Text style={styles.brandSealText}>{monogram}</Text>
            </View>

            <View style={styles.heroTextCol}>
              <View style={styles.heroNameRow}>
                <Text numberOfLines={1} style={styles.heroName}>{brandName}</Text>
                <Ionicons name="checkmark-circle" size={16} color={palette.goldSoft} />
              </View>

              <View style={styles.heroInlineMeta}>
                <Ionicons name="location" size={12} color={palette.goldSoft} />
                <Text style={styles.heroInlineMetaText}>Fournisseur verifie</Text>
              </View>

              <Text style={styles.heroMemberText}>Membre depuis Janvier 2021</Text>

              <View style={styles.heroPremiumPill}>
                <Ionicons name="diamond-outline" size={12} color={palette.goldSoft} />
                <Text style={styles.heroPremiumPillText}>Fournisseur Premium</Text>
              </View>

              <Text style={styles.heroTagText}>{tag}</Text>
            </View>
          </View>
        </ImageBackground>

        <View style={styles.metricsStrip}>
          {topMetrics.map((metric) => (
            <View key={metric.label} style={styles.metricItem}>
              <View style={styles.metricValueRow}>
                <Ionicons name={metric.icon} size={14} color={palette.goldSoft} />
                <Text style={styles.metricValue}>{metric.value}</Text>
              </View>
              <Text style={styles.metricLabel}>{metric.label}</Text>
            </View>
          ))}
        </View>
      </LinearGradient>

      <View style={styles.sectionCard}>
        <View style={styles.sectionHeaderRow}>
          <Text style={styles.sectionTitle}>Tableau de bord</Text>
          <Pressable accessibilityRole="button" style={styles.sectionLinkWrap}>
            <Text style={styles.sectionLink}>Voir tout</Text>
            <Ionicons name="chevron-forward" size={14} color={palette.goldSoft} />
          </Pressable>
        </View>

        <View style={styles.dashboardGrid}>
          {dashboardCards.map((card) => (
            <View key={card.label} style={styles.dashboardCard}>
              <Text style={styles.dashboardLabel}>{card.label}</Text>
              <Text style={styles.dashboardValue}>{card.value}</Text>
              <View style={styles.deltaRow}>
                <Text style={styles.dashboardDelta}>{card.delta}</Text>
                <Text style={styles.dashboardHint}>{card.hint}</Text>
              </View>
            </View>
          ))}
        </View>
      </View>

      <View style={styles.sectionCard}>
        <Text style={styles.sectionTitle}>Gestion de la boutique</Text>

        <View style={[styles.shopActionsRow, isCompactLayout ? styles.shopActionsRowCompact : null]}>
          {shopActions.map((action) => (
            <View key={action.label} style={[styles.shopActionItem, isCompactLayout ? styles.shopActionItemCompact : null]}>
              <View style={styles.shopActionIconWrap}>
                <Ionicons name={action.icon} size={17} color={palette.goldSoft} />
              </View>
              <Text style={styles.shopActionLabel}>{action.label}</Text>
              <Text style={styles.shopActionValue}>{action.value}</Text>
            </View>
          ))}
        </View>
      </View>

      <View style={[styles.bottomGrid, isCompactLayout ? styles.bottomGridCompact : null]}>
        <View style={[styles.bottomCard, styles.toolsCard, isCompactLayout ? styles.bottomCardCompact : null]}>
          <Text style={styles.bottomCardTitle}>Outils fournisseurs</Text>

          <View style={styles.toolList}>
            {toolLinks.map((tool) => (
              <Pressable key={tool} accessibilityRole="button" style={styles.toolRow}>
                <View style={styles.toolRowLeft}>
                  <View style={styles.toolIconWrap}>
                    <Ionicons name="add-circle-outline" size={14} color={palette.text} />
                  </View>
                  <Text style={styles.toolLabel}>{tool}</Text>
                </View>
                <Ionicons name="chevron-forward" size={15} color={palette.muted} />
              </Pressable>
            ))}
          </View>
        </View>

        <View style={[styles.bottomCard, styles.performanceCard, isCompactLayout ? styles.bottomCardCompact : null]}>
          <Text style={styles.bottomCardTitle}>Performance boutique</Text>

          <View style={styles.radarCardBody}>
            <View style={styles.radarWrap}>
              <View style={styles.radarOuter} />
              <View style={styles.radarMiddle} />
              <View style={styles.radarInner} />
              <View style={styles.radarAxisVertical} />
              <View style={styles.radarAxisHorizontal} />
              <View style={styles.radarGlow} />

              <Text style={[styles.radarLabel, styles.radarLabelTop]}>Produits</Text>
              <Text style={[styles.radarLabel, styles.radarLabelRightTop]}>Livraison</Text>
              <Text style={[styles.radarLabel, styles.radarLabelRightBottom]}>Service</Text>
              <Text style={[styles.radarLabel, styles.radarLabelBottom]}>Qualite</Text>
              <Text style={[styles.radarLabel, styles.radarLabelLeftBottom]}>Avis clients</Text>
              <Text style={[styles.radarLabel, styles.radarLabelLeftTop]}>Reactivite</Text>

              {radarLabels.map((label, index) => (
                <View key={label} style={[styles.radarPoint, radarPointStyle(index)]} />
              ))}
            </View>
          </View>

          <View style={styles.performanceFooter}>
            <View>
              <Text style={styles.performanceScoreLabel}>Score global</Text>
              <Text style={styles.performanceScoreValue}>98 / 100</Text>
            </View>

            <View style={styles.performanceBadge}>
              <Text style={styles.performanceBadgeText}>Excellent</Text>
            </View>
          </View>
        </View>

        <View style={[styles.bottomCard, styles.statusCard, isCompactLayout ? styles.bottomCardCompact : null]}>
          <Text style={styles.bottomCardTitle}>Statut fournisseur</Text>

          <View style={styles.statusList}>
            {statusRows.map((row) => (
              <View key={row.label} style={styles.statusRow}>
                <View style={styles.statusRowLeft}>
                  <View style={styles.statusIconWrap}>
                    <Ionicons name="shield-checkmark-outline" size={13} color={palette.text} />
                  </View>
                  <Text style={styles.statusLabel}>{row.label}</Text>
                </View>

                <Text style={[styles.statusValue, row.tone === "gold" ? styles.statusValueGold : styles.statusValueSuccess]}>
                  {row.value}
                </Text>
              </View>
            ))}
          </View>

          <LinearGradient
            colors={["rgba(212,160,23,0.30)", "rgba(212,160,23,0.12)"]}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.helpCard}
          >
            <View>
              <Text style={styles.helpTitle}>Centre d'aide fournisseur</Text>
              <Text style={styles.helpSubtitle}>Obtenir de l'aide et des conseils</Text>
            </View>

            <View style={styles.helpIconWrap}>
              <Ionicons name="headset-outline" size={18} color={palette.goldSoft} />
            </View>
          </LinearGradient>
        </View>
      </View>
    </View>
  );
}

function radarPointStyle(index: number) {
  switch (index) {
    case 0:
      return styles.radarPointTop;
    case 1:
      return styles.radarPointRightTop;
    case 2:
      return styles.radarPointRightBottom;
    case 3:
      return styles.radarPointBottom;
    case 4:
      return styles.radarPointLeftBottom;
    default:
      return styles.radarPointLeftTop;
  }
}

const styles = StyleSheet.create({
  root: {
    borderRadius: 28,
    paddingHorizontal: 14,
    paddingTop: 4,
    paddingBottom: 8,
    backgroundColor: palette.page,
    gap: 10,
  },
  heroShell: {
    borderRadius: 26,
    overflow: "hidden",
    borderWidth: 1,
    borderColor: palette.border,
  },
  heroBackground: {
    minHeight: 196,
    paddingHorizontal: 14,
    paddingTop: 10,
    justifyContent: "space-between",
  },
  heroBackgroundImage: {
    opacity: 0.62,
  },
  heroScrim: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: "rgba(5,7,12,0.42)",
  },
  heroTopRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    zIndex: 2,
  },
  heroTimeWrap: {
    width: 54,
    height: 24,
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(17,24,39,0.34)",
  },
  heroTime: {
    color: palette.text,
    fontSize: 12,
    fontWeight: "800",
  },
  heroIconRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
  },
  heroIconBtn: {
    width: 28,
    height: 28,
    borderRadius: 14,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(17,24,39,0.40)",
  },
  heroNotifBadge: {
    position: "absolute",
    top: -3,
    right: -2,
    minWidth: 14,
    height: 14,
    borderRadius: 7,
    paddingHorizontal: 3,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "#FB7185",
  },
  heroNotifBadgeText: {
    color: palette.text,
    fontSize: 8,
    fontWeight: "900",
  },
  heroContent: {
    zIndex: 2,
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    paddingBottom: 14,
  },
  brandSeal: {
    width: 68,
    height: 68,
    borderRadius: 34,
    borderWidth: 2,
    borderColor: palette.goldSoft,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(7,11,20,0.70)",
  },
  brandSealCrown: {
    color: palette.goldSoft,
    fontSize: 10,
    marginBottom: 1,
  },
  brandSealText: {
    color: palette.goldSoft,
    fontSize: 24,
    fontWeight: "900",
  },
  heroTextCol: {
    flex: 1,
    gap: 5,
  },
  heroNameRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 7,
  },
  heroName: {
    flexShrink: 1,
    color: palette.text,
    fontSize: 18,
    fontWeight: "900",
  },
  heroInlineMeta: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
  },
  heroInlineMetaText: {
    color: palette.goldSoft,
    fontSize: 12,
    fontWeight: "700",
  },
  heroMemberText: {
    color: palette.text,
    fontSize: 12,
    fontWeight: "600",
  },
  heroPremiumPill: {
    marginTop: 2,
    alignSelf: "flex-start",
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 999,
    backgroundColor: "rgba(212,160,23,0.22)",
    borderWidth: 1,
    borderColor: "rgba(243,210,122,0.24)",
  },
  heroPremiumPillText: {
    color: palette.goldSoft,
    fontSize: 11,
    fontWeight: "900",
  },
  heroTagText: {
    marginTop: 2,
    color: palette.muted,
    fontSize: 11,
    fontWeight: "700",
  },
  metricsStrip: {
    flexDirection: "row",
    alignItems: "stretch",
    justifyContent: "space-between",
    gap: 6,
    paddingHorizontal: 10,
    paddingVertical: 8,
    backgroundColor: "rgba(17,24,39,0.95)",
    borderTopWidth: 1,
    borderTopColor: "rgba(212,160,23,0.16)",
  },
  metricItem: {
    flex: 1,
    alignItems: "center",
    gap: 4,
  },
  metricValueRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
  },
  metricValue: {
    color: palette.text,
    fontSize: 13,
    fontWeight: "900",
  },
  metricLabel: {
    color: palette.muted,
    fontSize: 9.5,
    fontWeight: "700",
    textAlign: "center",
  },
  sectionCard: {
    borderRadius: 22,
    padding: 10,
    backgroundColor: palette.surface,
    borderWidth: 1,
    borderColor: "rgba(212,160,23,0.12)",
    gap: 10,
  },
  sectionHeaderRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 12,
  },
  sectionTitle: {
    color: palette.text,
    fontSize: 15,
    fontWeight: "900",
  },
  sectionLinkWrap: {
    flexDirection: "row",
    alignItems: "center",
    gap: 2,
  },
  sectionLink: {
    color: palette.goldSoft,
    fontSize: 12,
    fontWeight: "800",
  },
  dashboardGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
  },
  dashboardCard: {
    width: "47.8%",
    borderRadius: 18,
    paddingHorizontal: 10,
    paddingVertical: 10,
    backgroundColor: palette.surfaceSoft,
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.04)",
    gap: 7,
  },
  dashboardLabel: {
    color: palette.muted,
    fontSize: 11,
    fontWeight: "700",
  },
  dashboardValue: {
    color: palette.text,
    fontSize: 16,
    fontWeight: "900",
  },
  deltaRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    flexWrap: "wrap",
  },
  dashboardDelta: {
    color: palette.success,
    fontSize: 11,
    fontWeight: "900",
  },
  dashboardHint: {
    color: palette.muted,
    fontSize: 10,
    fontWeight: "700",
  },
  shopActionsRow: {
    flexDirection: "row",
    flexWrap: "wrap",
    justifyContent: "space-between",
    rowGap: 8,
  },
  shopActionsRowCompact: {
    rowGap: 10,
    columnGap: 8,
  },
  shopActionItem: {
    width: "31%",
    alignItems: "center",
    gap: 6,
  },
  shopActionItemCompact: {
    width: "48%",
    borderRadius: 16,
    paddingHorizontal: 8,
    paddingVertical: 10,
    backgroundColor: "rgba(255,255,255,0.04)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.05)",
  },
  shopActionIconWrap: {
    width: 40,
    height: 40,
    borderRadius: 14,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(255,255,255,0.04)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.06)",
  },
  shopActionLabel: {
    color: palette.text,
    fontSize: 10,
    fontWeight: "700",
    textAlign: "center",
  },
  shopActionValue: {
    color: palette.goldSoft,
    fontSize: 12,
    fontWeight: "900",
  },
  bottomGrid: {
    flexDirection: "row",
    gap: 8,
  },
  bottomGridCompact: {
    flexDirection: "column",
  },
  bottomCard: {
    borderRadius: 20,
    padding: 10,
    backgroundColor: palette.surface,
    borderWidth: 1,
    borderColor: "rgba(212,160,23,0.12)",
    gap: 10,
    minHeight: 226,
  },
  bottomCardCompact: {
    width: "100%",
    minHeight: 0,
    flexGrow: 0,
    flexShrink: 1,
  },
  toolsCard: {
    flex: 1.02,
  },
  performanceCard: {
    flex: 1.18,
  },
  statusCard: {
    flex: 0.96,
  },
  bottomCardTitle: {
    color: palette.text,
    fontSize: 13,
    fontWeight: "900",
  },
  toolList: {
    gap: 8,
  },
  toolRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
  },
  toolRowLeft: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  toolIconWrap: {
    width: 24,
    height: 24,
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(255,255,255,0.05)",
  },
  toolLabel: {
    flex: 1,
    color: palette.text,
    fontSize: 11,
    fontWeight: "700",
  },
  radarCardBody: {
    alignItems: "center",
    justifyContent: "center",
  },
  radarWrap: {
    width: 170,
    height: 160,
    alignItems: "center",
    justifyContent: "center",
  },
  radarOuter: {
    position: "absolute",
    width: 104,
    height: 104,
    borderRadius: 28,
    borderWidth: 1,
    borderColor: "rgba(243,210,122,0.30)",
    transform: [{ rotate: "22deg" }],
  },
  radarMiddle: {
    position: "absolute",
    width: 76,
    height: 76,
    borderRadius: 22,
    borderWidth: 1,
    borderColor: "rgba(243,210,122,0.20)",
    transform: [{ rotate: "22deg" }],
  },
  radarInner: {
    position: "absolute",
    width: 46,
    height: 46,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: "rgba(243,210,122,0.14)",
    transform: [{ rotate: "22deg" }],
  },
  radarAxisVertical: {
    position: "absolute",
    width: 1,
    height: 110,
    backgroundColor: "rgba(243,210,122,0.14)",
  },
  radarAxisHorizontal: {
    position: "absolute",
    width: 110,
    height: 1,
    backgroundColor: "rgba(243,210,122,0.14)",
  },
  radarGlow: {
    width: 76,
    height: 76,
    borderRadius: 26,
    backgroundColor: "rgba(212,160,23,0.18)",
    borderWidth: 1,
    borderColor: "rgba(243,210,122,0.40)",
    transform: [{ rotate: "22deg" }],
  },
  radarLabel: {
    position: "absolute",
    color: palette.muted,
    fontSize: 9,
    fontWeight: "700",
  },
  radarLabelTop: { top: 0 },
  radarLabelRightTop: { right: 0, top: 28 },
  radarLabelRightBottom: { right: 4, bottom: 28 },
  radarLabelBottom: { bottom: 0 },
  radarLabelLeftBottom: { left: 0, bottom: 28 },
  radarLabelLeftTop: { left: 6, top: 28 },
  radarPoint: {
    position: "absolute",
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: palette.goldSoft,
  },
  radarPointTop: { top: 22 },
  radarPointRightTop: { right: 36, top: 44 },
  radarPointRightBottom: { right: 36, bottom: 44 },
  radarPointBottom: { bottom: 22 },
  radarPointLeftBottom: { left: 36, bottom: 44 },
  radarPointLeftTop: { left: 36, top: 44 },
  performanceFooter: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
    paddingHorizontal: 6,
    paddingVertical: 8,
    borderRadius: 14,
    backgroundColor: "rgba(255,255,255,0.04)",
  },
  performanceScoreLabel: {
    color: palette.muted,
    fontSize: 10,
    fontWeight: "700",
  },
  performanceScoreValue: {
    marginTop: 2,
    color: palette.goldSoft,
    fontSize: 17,
    fontWeight: "900",
  },
  performanceBadge: {
    borderRadius: 12,
    paddingHorizontal: 10,
    paddingVertical: 6,
    backgroundColor: "rgba(212,160,23,0.22)",
  },
  performanceBadgeText: {
    color: palette.text,
    fontSize: 10,
    fontWeight: "900",
  },
  statusList: {
    gap: 10,
  },
  statusRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
  },
  statusRowLeft: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  statusIconWrap: {
    width: 24,
    height: 24,
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(255,255,255,0.05)",
  },
  statusLabel: {
    color: palette.text,
    fontSize: 11,
    fontWeight: "700",
  },
  statusValue: {
    fontSize: 11,
    fontWeight: "900",
  },
  statusValueSuccess: {
    color: palette.success,
  },
  statusValueGold: {
    color: palette.goldSoft,
  },
  helpCard: {
    marginTop: "auto",
    borderRadius: 16,
    paddingHorizontal: 10,
    paddingVertical: 10,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 10,
    borderWidth: 1,
    borderColor: "rgba(243,210,122,0.20)",
  },
  helpTitle: {
    color: palette.text,
    fontSize: 11,
    fontWeight: "900",
  },
  helpSubtitle: {
    marginTop: 2,
    color: palette.goldSoft,
    fontSize: 9.5,
    fontWeight: "700",
  },
  helpIconWrap: {
    width: 34,
    height: 34,
    borderRadius: 17,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(17,24,39,0.76)",
    borderWidth: 1,
    borderColor: "rgba(243,210,122,0.18)",
  },
});