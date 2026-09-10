import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  Image,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { LinearGradient } from "expo-linear-gradient";

import { useAuth } from "../auth/AuthContext";
import { resolvePhotoUri } from "../utils/userPhoto";

type IconName = keyof typeof Ionicons.glyphMap;

type NavItem = { id: string; icon: IconName; label: string; badge?: string; chevron?: boolean };
type NavSection = { id: string; title?: string; items: NavItem[] };

const NAV: NavSection[] = [
  { id: "main", items: [{ id: "dashboard", icon: "grid-outline", label: "Tableau de bord" }] },
  {
    id: "gestion",
    title: "GESTION",
    items: [
      { id: "users", icon: "people-outline", label: "Utilisateurs", chevron: true },
      { id: "vendors", icon: "briefcase-outline", label: "Vendeurs", chevron: true },
      { id: "boutiques", icon: "storefront-outline", label: "Boutiques", chevron: true },
      { id: "products", icon: "cube-outline", label: "Produits", chevron: true },
      { id: "categories", icon: "albums-outline", label: "Catégories", chevron: true },
      { id: "orders", icon: "cart-outline", label: "Commandes", chevron: true },
      { id: "returns", icon: "refresh-outline", label: "Retours & Remboursements", chevron: true },
      { id: "reviews", icon: "star-outline", label: "Avis & Notes", chevron: true },
      { id: "messages", icon: "chatbubbles-outline", label: "Messages", chevron: true },
    ],
  },
  {
    id: "marketing",
    title: "MARKETING",
    items: [
      { id: "promos", icon: "pricetag-outline", label: "Offres & Promotions", chevron: true },
      { id: "flash", icon: "flash-outline", label: "Offres Flash", chevron: true },
      { id: "banners", icon: "image-outline", label: "Bannières", chevron: true },
      { id: "coupons", icon: "ticket-outline", label: "Coupons", chevron: true },
      { id: "loyalty", icon: "gift-outline", label: "Programmes fidélité", chevron: true },
      { id: "ads", icon: "megaphone-outline", label: "Publicités", chevron: true },
    ],
  },
  {
    id: "contenu",
    title: "CONTENU",
    items: [
      { id: "pages", icon: "document-text-outline", label: "Pages", chevron: true },
      { id: "blog", icon: "newspaper-outline", label: "Blog", chevron: true },
      { id: "faq", icon: "help-circle-outline", label: "FAQ", chevron: true },
      { id: "menus", icon: "menu-outline", label: "Menus", chevron: true },
      { id: "comments", icon: "chatbox-ellipses-outline", label: "Commentaires", chevron: true },
    ],
  },
  {
    id: "rapports",
    title: "RAPPORTS",
    items: [
      { id: "sales", icon: "bar-chart-outline", label: "Ventes", chevron: true },
      { id: "stats", icon: "stats-chart-outline", label: "Statistiques", chevron: true },
      { id: "reports", icon: "reader-outline", label: "Rapports", chevron: true },
      { id: "exports", icon: "download-outline", label: "Exportations", chevron: true },
    ],
  },
  {
    id: "config",
    title: "CONFIGURATION",
    items: [
      { id: "settings", icon: "settings-outline", label: "Paramètres", chevron: true },
      { id: "currency", icon: "globe-outline", label: "Devise & Langues", chevron: true },
      { id: "payments", icon: "card-outline", label: "Méthodes de paiement", chevron: true },
      { id: "delivery", icon: "bicycle-outline", label: "Livraison", chevron: true },
      { id: "taxes", icon: "calculator-outline", label: "Taxes", chevron: true },
      { id: "security", icon: "shield-checkmark-outline", label: "Sécurité", chevron: true },
      { id: "seo", icon: "search-outline", label: "SEO & Analytics", chevron: true },
      { id: "maintenance", icon: "construct-outline", label: "Maintenance", chevron: true },
    ],
  },
];

const KPI_PRIMARY = [
  { id: "sales", icon: "wallet" as IconName, label: "Ventes totales", value: "125 430.50 €", delta: "+ 12.5% vs Avril", tint: "#A855F7" },
  { id: "orders", icon: "cart" as IconName, label: "Commandes", value: "1,248", delta: "+ 8.3% vs Avril", tint: "#22D3EE" },
  { id: "users", icon: "people" as IconName, label: "Utilisateurs", value: "25,890", delta: "+ 15.7% vs Avril", tint: "#34D399" },
  { id: "vendors", icon: "briefcase" as IconName, label: "Vendeurs", value: "1,245", delta: "+ 10.2% vs Avril", tint: "#F59E0B" },
  { id: "products", icon: "cube" as IconName, label: "Produits", value: "12,458", delta: "+ 7.6% vs Avril", tint: "#EC4899" },
  { id: "visits", icon: "eye" as IconName, label: "Visites", value: "256,789", delta: "+ 18.4% vs Avril", tint: "#60A5FA" },
];

const KPI_SECONDARY = [
  { id: "basket", icon: "basket" as IconName, label: "Panier moyen", value: "100.51 €", delta: "+ 9.3% vs Avril", tint: "#A855F7" },
  { id: "conv", icon: "trending-up" as IconName, label: "Taux de conversion", value: "3.25%", delta: "+ 0.8% vs Avril", tint: "#22D3EE" },
  { id: "uniq", icon: "people-circle" as IconName, label: "Visiteurs uniques", value: "125,430", delta: "+ 15.7% vs Avril", tint: "#34D399" },
  { id: "bounce", icon: "exit" as IconName, label: "Taux de rebond", value: "28.45%", delta: "- 2.1% vs Avril", tint: "#F59E0B", down: true },
  { id: "csat", icon: "happy" as IconName, label: "Clients satisfaits", value: "4.8/5", delta: "+ 0.6% vs Avril", tint: "#EC4899" },
];

const ORDERS = [
  { id: "#CMD-12548", client: "Sophie L.", amount: "149.99 €", status: "Livrée", tone: "ok", date: "31 Mai 2024" },
  { id: "#CMD-12547", client: "Marc D.", amount: "89.50 €", status: "En cours", tone: "info", date: "31 Mai 2024" },
  { id: "#CMD-12546", client: "Emma T.", amount: "239.90 €", status: "Expédiée", tone: "warn", date: "30 Mai 2024" },
  { id: "#CMD-12545", client: "Julien P.", amount: "59.99 €", status: "En attente", tone: "muted", date: "30 Mai 2024" },
  { id: "#CMD-12544", client: "Laura B.", amount: "199.00 €", status: "Annulée", tone: "danger", date: "30 Mai 2024" },
];

const TOP_PRODUCTS = [
  { name: "Parfum Élégance Premium", sales: "1,245", revenue: "24,990.00 €" },
  { name: "Laptop Gaming Pro 15.6\"", sales: "876", revenue: "699,024.00 €" },
  { name: "Console Next Gen 1TB", sales: "654", revenue: "326,346.00 €" },
  { name: "Montre Connectée X1", sales: "543", revenue: "32,543.57 €" },
  { name: "Casque Sans Fil Pro", sales: "432", revenue: "19,440.00 €" },
];

const LIVE = [
  { icon: "cart-outline" as IconName, label: "Nouvelle commande #CMD-12548", time: "il y a 2 min", tint: "#A855F7" },
  { icon: "person-add-outline" as IconName, label: "Nouveau vendeur inscrit", sub: "TechWorld Store", time: "il y a 5 min", tint: "#22D3EE" },
  { icon: "cube-outline" as IconName, label: "Produit ajouté", sub: "Smartwatch Series 9", time: "il y a 7 min", tint: "#34D399" },
  { icon: "star-outline" as IconName, label: "Avis laissé", sub: "Parfum Élégance Premium", time: "il y a 10 min", tint: "#F59E0B" },
  { icon: "card-outline" as IconName, label: "Retrait effectué", sub: "250.00 € par TechWorld Store", time: "il y a 12 min", tint: "#EC4899" },
];

const USERS_TBL = [
  { name: "Sophie Martin", email: "sophie@email.com", role: "Client", status: "Actif", tone: "ok" },
  { name: "Marc Dubois", email: "marc@email.com", role: "Vendeur", status: "Actif", tone: "ok" },
  { name: "Emma Leroy", email: "emma@email.com", role: "Client", status: "Actif", tone: "ok" },
  { name: "Julien Bernard", email: "julien@email.com", role: "Vendeur", status: "Suspendu", tone: "danger" },
  { name: "Laura Petit", email: "laura@email.com", role: "Client", status: "Actif", tone: "ok" },
];

const VENDORS_TBL = [
  { name: "TechWorld Store", boutique: "techworld@email.com", products: 245, status: "Actif", tone: "ok" },
  { name: "Beauty Palace", boutique: "beauty@palace.com", products: 186, status: "Actif", tone: "ok" },
  { name: "Game Universe", boutique: "game@universe.com", products: 321, status: "Actif", tone: "ok" },
  { name: "Home & Life", boutique: "home@life.com", products: 89, status: "En attente", tone: "warn" },
  { name: "Fashion Style", boutique: "fashion@style.com", products: 156, status: "Suspendu", tone: "danger" },
];

const PRODUCTS_TBL = [
  { name: "Parfum Élégance Premium", category: "Beauté", price: "45.99 €", stock: 120, status: "Actif" },
  { name: "Laptop Gaming Pro 15.6\"", category: "Informatique", price: "799.99 €", stock: 45, status: "Actif" },
  { name: "Console Next Gen 1TB", category: "Console", price: "499.99 €", stock: 32, status: "Actif" },
  { name: "Montre Connectée X1", category: "Accessoires", price: "59.99 €", stock: 78, status: "Actif" },
  { name: "Casque Sans Fil Pro", category: "Accessoires", price: "45.00 €", stock: 96, status: "Actif" },
];

const PROMOS_TBL = [
  { name: "Summer Flash Sale", type: "Flash", reduction: "-35%", status: "Active", typeTint: "#EC4899" },
  { name: "Welcome Coupon", type: "Coupon", reduction: "-10€", status: "Active", typeTint: "#22D3EE" },
  { name: "Gaming Week", type: "Promotion", reduction: "-20%", status: "Active", typeTint: "#A855F7" },
  { name: "Beauty Special", type: "Promotion", reduction: "-15%", status: "Active", typeTint: "#A855F7" },
  { name: "Free Shipping", type: "Livraison", reduction: "Gratuit", status: "Active", typeTint: "#34D399" },
];

const BANNERS_TBL = [
  { name: "Summer Sale 2024", placement: "Accueil - Top", on: true },
  { name: "Gaming Zone", placement: "Catégorie", on: true },
  { name: "Beauty Collection", placement: "Accueil - Milieu", on: true },
  { name: "New Arrivals", placement: "Accueil - Bas", on: false },
  { name: "Flash Offers", placement: "Sidebar", on: true },
];

const SYSTEM_STATUS = [
  { label: "Serveur", value: "Opérationnel" },
  { label: "Base de données", value: "Opérationnel" },
  { label: "Cache Redis", value: "Opérationnel" },
  { label: "Stockage", value: "Opérationnel" },
  { label: "Paiements", value: "Opérationnel" },
  { label: "Email Service", value: "Opérationnel" },
];

const COUNTRIES = [
  { name: "France", value: "28.5%", color: "#A855F7" },
  { name: "Belgique", value: "18.2%", color: "#EC4899" },
  { name: "Suisse", value: "12.7%", color: "#22D3EE" },
  { name: "Canada", value: "8.9%", color: "#34D399" },
  { name: "Maroc", value: "6.3%", color: "#F59E0B" },
  { name: "Autres", value: "25.4%", color: "#60A5FA" },
];

const PAYMENTS = [
  { name: "Carte bancaire", value: "45.2%", amount: "56,671.80 €" },
  { name: "PayPal", value: "28.7%", amount: "35,976.45 €" },
  { name: "Virement bancaire", value: "15.3%", amount: "19,176.09 €" },
  { name: "Apple Pay", value: "6.4%", amount: "8,087.62 €" },
  { name: "Autres", value: "4.4%", amount: "5,518.74 €" },
];

const ALERTS = [
  { icon: "warning" as IconName, label: "Stock faible pour 15 produits", time: "il y a 5 min", tint: "#F59E0B" },
  { icon: "close-circle" as IconName, label: "5 commandes en échec de paiement", time: "il y a 15 min", tint: "#EF4444" },
  { icon: "chatbubble" as IconName, label: "Nouveau message de support", time: "il y a 25 min", tint: "#22D3EE" },
  { icon: "cloud-done" as IconName, label: "Sauvegarde automatique réussie", time: "il y a 1 heure", tint: "#34D399" },
  { icon: "refresh" as IconName, label: "Mise à jour disponible", time: "il y a 2 heures", tint: "#A855F7" },
];

const REPARTITION = [
  { name: "Beauté & Bien-être", value: "35.6%", amount: "44,687 €", color: "#A855F7" },
  { name: "Informatique", value: "26.4%", amount: "35,623 €", color: "#22D3EE" },
  { name: "Console & Gaming", value: "20.1%", amount: "25,196 €", color: "#34D399" },
  { name: "Maison & Lifestyle", value: "10.5%", amount: "13,162 €", color: "#F59E0B" },
  { name: "Autres", value: "5.4%", amount: "6,762 €", color: "#EC4899" },
];

// Mock chart points (heights 0-1)
const SALES_LINE = [0.42, 0.55, 0.48, 0.62, 0.51, 0.58, 0.66, 0.72, 0.68, 0.78, 0.74, 0.82, 0.88, 0.83, 0.91, 0.86, 0.94, 0.89, 0.96, 0.92, 0.78, 0.84, 0.74, 0.81, 0.69, 0.76, 0.82, 0.88, 0.92, 0.85, 0.96];
const ORDERS_LINE = [0.32, 0.45, 0.38, 0.52, 0.41, 0.48, 0.56, 0.62, 0.58, 0.68, 0.64, 0.72, 0.78, 0.73, 0.81, 0.76, 0.84, 0.79, 0.86, 0.82, 0.68, 0.74, 0.64, 0.71, 0.59, 0.66, 0.72, 0.78, 0.82, 0.75, 0.86];

export default function AdminDashboardScreen() {
  const { user, profile, logout } = useAuth();
  const [active, setActive] = useState("dashboard");
  const styles = useMemo(() => makeStyles(), []);

  const adminName = profile?.display_name || profile?.full_name || user?.name || "Admin TOTEKA";
  const avatarUri = resolvePhotoUri(user?.photo || profile?.photo, "https://images.unsplash.com/photo-1531123897727-8f129e1688ce?auto=format&fit=crop&w=200&q=70");

  return (
    <SafeAreaView edges={["top", "left", "right"] as const} style={styles.safe}>
      {/* Top Bar */}
      <View style={styles.topbar}>
        <View style={styles.brandRow}>
          <View style={styles.brandLogo}>
            <Ionicons name="triangle" size={14} color="#FFFFFF" />
          </View>
          <Text style={styles.brand}>TOTEKA</Text>
          <Pressable accessibilityRole="button" style={styles.iconBtn}>
            <Ionicons name="menu" size={14} color="#94A3B8" />
          </Pressable>
        </View>

        <View style={styles.searchWrap}>
          <Ionicons name="search" size={12} color="#64748B" />
          <Text style={styles.searchPh}>Rechercher un produit, un utilisateur, une commande…</Text>
          <View style={styles.kbd}><Text style={styles.kbdText}>⌘ K</Text></View>
        </View>

        <View style={styles.topActions}>
          <Pressable accessibilityRole="button" style={styles.iconPill}>
            <Ionicons name="notifications-outline" size={13} color="#E2E8F0" />
            <View style={styles.dotBadge}><Text style={styles.dotBadgeText}>5</Text></View>
          </Pressable>
          <Pressable accessibilityRole="button" style={styles.iconPill}>
            <Ionicons name="chatbubble-ellipses-outline" size={13} color="#E2E8F0" />
            <View style={styles.dotBadge}><Text style={styles.dotBadgeText}>3</Text></View>
          </Pressable>
          <Pressable accessibilityRole="button" style={styles.iconPill}>
            <Ionicons name="globe-outline" size={13} color="#E2E8F0" />
          </Pressable>
          <Pressable accessibilityRole="button" style={styles.langPill}>
            <Ionicons name="flag-outline" size={11} color="#E2E8F0" />
            <Text style={styles.langText}>FR</Text>
            <Ionicons name="chevron-down" size={10} color="#94A3B8" />
          </Pressable>
          <Pressable accessibilityRole="button" onPress={logout} style={styles.adminChip}>
            <Image source={{ uri: avatarUri }} style={styles.adminAvatar} />
            <View>
              <Text style={styles.adminName}>{adminName}</Text>
              <Text style={styles.adminRole}>Super Administrateur</Text>
            </View>
            <Ionicons name="chevron-down" size={11} color="#94A3B8" />
          </Pressable>
        </View>
      </View>

      <View style={{ flex: 1, flexDirection: "row" }}>
        {/* Sidebar */}
        <ScrollView style={styles.sidebar} contentContainerStyle={{ paddingVertical: 10 }} showsVerticalScrollIndicator={false}>
          {NAV.map((section) => (
            <View key={section.id} style={{ marginBottom: 10 }}>
              {section.title ? <Text style={styles.navSectionTitle}>{section.title}</Text> : null}
              {section.items.map((it) => {
                const isActive = active === it.id;
                return (
                  <Pressable
                    key={it.id}
                    accessibilityRole="button"
                    onPress={() => setActive(it.id)}
                    style={[styles.navItem, isActive && styles.navItemActive]}
                  >
                    <Ionicons name={it.icon} size={13} color={isActive ? "#A855F7" : "#94A3B8"} />
                    <Text style={[styles.navLabel, isActive && styles.navLabelActive]} numberOfLines={1}>
                      {it.label}
                    </Text>
                    {it.chevron ? <Ionicons name="chevron-forward" size={11} color="#475569" /> : null}
                  </Pressable>
                );
              })}
            </View>
          ))}

          <View style={styles.proCard}>
            <View style={styles.proHeader}>
              <Text style={styles.proTitle}>Version PRO</Text>
              <Ionicons name="diamond" size={11} color="#FACC15" />
            </View>
            <Text style={styles.proSub}>Accédez à toutes les fonctionnalités</Text>
            <Pressable accessibilityRole="button" style={styles.proBtn}>
              <LinearGradient colors={["#7C3AED", "#A855F7", "#EC4899"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 0 }} style={styles.proBtnBg}>
                <Text style={styles.proBtnText}>Mettre à niveau</Text>
              </LinearGradient>
            </Pressable>
          </View>
        </ScrollView>

        {/* Main */}
        <ScrollView style={styles.main} contentContainerStyle={{ padding: 14, paddingBottom: 40 }} showsVerticalScrollIndicator={false}>
          <View style={styles.pageHeader}>
            <View>
              <Text style={styles.pageTitle}>Tableau de bord</Text>
              <Text style={styles.pageSub}>Bienvenue sur l'interface d'administration TOTEKA</Text>
            </View>
            <View style={styles.pageActions}>
              <Pressable accessibilityRole="button" style={styles.btnGhost}>
                <Ionicons name="download-outline" size={11} color="#E2E8F0" />
                <Text style={styles.btnGhostText}>Exporter</Text>
              </Pressable>
              <Pressable accessibilityRole="button" style={styles.btnPrimary}>
                <Ionicons name="refresh" size={11} color="#FFFFFF" />
                <Text style={styles.btnPrimaryText}>Actualiser</Text>
              </Pressable>
              <Pressable accessibilityRole="button" style={styles.btnGhost}>
                <Ionicons name="calendar-outline" size={11} color="#E2E8F0" />
                <Text style={styles.btnGhostText}>01 Mai - 31 Mai 2024</Text>
              </Pressable>
            </View>
          </View>

          {/* Primary KPIs */}
          <View style={styles.kpiGrid}>
            {KPI_PRIMARY.map((k) => <KpiCard key={k.id} kpi={k} styles={styles} />)}
          </View>

          {/* Charts row */}
          <View style={styles.row2}>
            <View style={[styles.card, { flex: 2 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Évolution des ventes</Text>
                <View style={styles.menuPill}><Text style={styles.menuPillText}>Mensuel</Text><Ionicons name="chevron-down" size={9} color="#94A3B8" /></View>
              </View>
              <View style={styles.legendRow}>
                <Legend color="#A855F7" label="Ventes (EUR)" />
                <Legend color="#EC4899" label="Commandes" />
              </View>
              <LineChart styles={styles} sales={SALES_LINE} orders={ORDERS_LINE} />
            </View>

            <View style={[styles.card, { flex: 1.2 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Répartition des ventes</Text>
                <Text style={styles.linkText}>Voir le rapport</Text>
              </View>
              <View style={styles.donutRow}>
                <Donut total="125,430.50 €" segments={REPARTITION} styles={styles} />
                <View style={{ flex: 1, gap: 6 }}>
                  {REPARTITION.map((r) => (
                    <View key={r.name} style={styles.legendItem}>
                      <View style={[styles.legendDot, { backgroundColor: r.color }]} />
                      <Text style={styles.legendName} numberOfLines={1}>{r.name}</Text>
                      <Text style={styles.legendVal}>{r.value}</Text>
                      <Text style={styles.legendAmt}>{r.amount}</Text>
                    </View>
                  ))}
                </View>
              </View>
            </View>
          </View>

          {/* Secondary KPIs */}
          <View style={styles.kpiGrid}>
            {KPI_SECONDARY.map((k) => <KpiCard key={k.id} kpi={k} styles={styles} />)}
          </View>

          {/* Orders / Top products / Live */}
          <View style={styles.row3}>
            <View style={[styles.card, { flex: 1.2 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Commandes récentes</Text>
                <Text style={styles.linkText}>Voir tout</Text>
              </View>
              <TableHeader cols={["ID", "Client", "Montant", "Statut", "Date"]} styles={styles} />
              {ORDERS.map((o) => (
                <View key={o.id} style={styles.tableRow}>
                  <Text style={[styles.cell, styles.cellMono]}>{o.id}</Text>
                  <Text style={styles.cell}>{o.client}</Text>
                  <Text style={[styles.cell, styles.cellStrong]}>{o.amount}</Text>
                  <View style={[styles.cell, { flexDirection: "row" }]}><StatusPill label={o.status} tone={o.tone} styles={styles} /></View>
                  <Text style={styles.cellMuted}>{o.date}</Text>
                </View>
              ))}
            </View>

            <View style={[styles.card, { flex: 1.1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Produits les plus vendus</Text>
                <Text style={styles.linkText}>Voir tout</Text>
              </View>
              <TableHeader cols={["Produit", "Ventes", "Revenus"]} styles={styles} />
              {TOP_PRODUCTS.map((p) => (
                <View key={p.name} style={styles.tableRow}>
                  <View style={[styles.cell, { flexDirection: "row", alignItems: "center", gap: 6 }]}>
                    <View style={styles.thumb}><Ionicons name="cube" size={11} color="#94A3B8" /></View>
                    <Text style={styles.cell} numberOfLines={1}>{p.name}</Text>
                  </View>
                  <Text style={styles.cell}>{p.sales}</Text>
                  <Text style={[styles.cell, styles.cellStrong]}>{p.revenue}</Text>
                </View>
              ))}
            </View>

            <View style={[styles.card, { flex: 1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Activité en temps réel</Text>
                <View style={styles.livePulse}><View style={styles.livePulseDot} /></View>
              </View>
              {LIVE.map((l, idx) => (
                <View key={idx} style={styles.liveRow}>
                  <View style={[styles.liveDot, { backgroundColor: l.tint }]} />
                  <View style={{ flex: 1 }}>
                    <Text style={styles.liveLabel} numberOfLines={1}>{l.label}</Text>
                    {l.sub ? <Text style={styles.liveSub} numberOfLines={1}>{l.sub}</Text> : null}
                  </View>
                  <Text style={styles.liveTime}>{l.time}</Text>
                </View>
              ))}
            </View>
          </View>

          {/* Users / Vendors */}
          <View style={styles.row2}>
            <View style={[styles.card, { flex: 1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Gestion des utilisateurs</Text>
                <Text style={styles.linkText}>Voir tout</Text>
              </View>
              <TableHeader cols={["Utilisateur", "Email", "Rôle", "Statut", "Actions"]} styles={styles} />
              {USERS_TBL.map((u) => (
                <View key={u.email} style={styles.tableRow}>
                  <View style={[styles.cell, { flexDirection: "row", alignItems: "center", gap: 6 }]}>
                    <View style={styles.avatarSm}><Text style={styles.avatarSmText}>{u.name[0]}</Text></View>
                    <Text style={styles.cell} numberOfLines={1}>{u.name}</Text>
                  </View>
                  <Text style={styles.cellMuted} numberOfLines={1}>{u.email}</Text>
                  <Text style={styles.cell}>{u.role}</Text>
                  <View style={[styles.cell, { flexDirection: "row" }]}><StatusPill label={u.status} tone={u.tone} styles={styles} /></View>
                  <View style={[styles.cell, { flexDirection: "row", gap: 4 }]}>
                    <RowAction icon="create-outline" />
                    <RowAction icon="trash-outline" tone="danger" />
                  </View>
                </View>
              ))}
            </View>

            <View style={[styles.card, { flex: 1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Gestion des vendeurs</Text>
                <Text style={styles.linkText}>Voir tout</Text>
              </View>
              <TableHeader cols={["Vendeur", "Boutique", "Produits", "Statut", "Actions"]} styles={styles} />
              {VENDORS_TBL.map((v) => (
                <View key={v.name} style={styles.tableRow}>
                  <View style={[styles.cell, { flexDirection: "row", alignItems: "center", gap: 6 }]}>
                    <View style={[styles.avatarSm, { backgroundColor: "#1F1B2E" }]}><Ionicons name="storefront" size={9} color="#A855F7" /></View>
                    <Text style={styles.cell} numberOfLines={1}>{v.name}</Text>
                  </View>
                  <Text style={styles.cellMuted} numberOfLines={1}>{v.boutique}</Text>
                  <Text style={styles.cell}>{v.products}</Text>
                  <View style={[styles.cell, { flexDirection: "row" }]}><StatusPill label={v.status} tone={v.tone} styles={styles} /></View>
                  <View style={[styles.cell, { flexDirection: "row", gap: 4 }]}>
                    <RowAction icon="create-outline" />
                    <RowAction icon="trash-outline" tone="danger" />
                  </View>
                </View>
              ))}
            </View>
          </View>

          {/* Products / Promos / Banners */}
          <View style={styles.row3}>
            <View style={[styles.card, { flex: 1.1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Gestion des produits</Text>
                <Text style={styles.linkText}>Voir tout</Text>
              </View>
              <TableHeader cols={["Produit", "Catégorie", "Prix", "Stock", "Statut"]} styles={styles} />
              {PRODUCTS_TBL.map((p) => (
                <View key={p.name} style={styles.tableRow}>
                  <View style={[styles.cell, { flexDirection: "row", alignItems: "center", gap: 6 }]}>
                    <View style={styles.thumb}><Ionicons name="cube" size={10} color="#94A3B8" /></View>
                    <Text style={styles.cell} numberOfLines={1}>{p.name}</Text>
                  </View>
                  <Text style={styles.cellMuted}>{p.category}</Text>
                  <Text style={styles.cell}>{p.price}</Text>
                  <Text style={styles.cell}>{p.stock}</Text>
                  <View style={[styles.cell, { flexDirection: "row" }]}><StatusPill label={p.status} tone="ok" styles={styles} /></View>
                </View>
              ))}
            </View>

            <View style={[styles.card, { flex: 1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Offres & Promotions</Text>
                <Text style={styles.linkText}>Voir tout</Text>
              </View>
              <TableHeader cols={["Offre", "Type", "Réduction", "Statut"]} styles={styles} />
              {PROMOS_TBL.map((p) => (
                <View key={p.name} style={styles.tableRow}>
                  <Text style={styles.cell} numberOfLines={1}>{p.name}</Text>
                  <View style={[styles.cell, { flexDirection: "row" }]}>
                    <View style={[styles.typePill, { backgroundColor: p.typeTint + "22", borderColor: p.typeTint + "55" }]}>
                      <Text style={[styles.typePillText, { color: p.typeTint }]}>{p.type}</Text>
                    </View>
                  </View>
                  <Text style={styles.cell}>{p.reduction}</Text>
                  <View style={[styles.cell, { flexDirection: "row" }]}><StatusPill label={p.status} tone="ok" styles={styles} /></View>
                </View>
              ))}
            </View>

            <View style={[styles.card, { flex: 1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Bannières</Text>
                <Text style={styles.linkText}>Voir tout</Text>
              </View>
              <TableHeader cols={["Bannière", "Emplacement", "Statut"]} styles={styles} />
              {BANNERS_TBL.map((b) => (
                <View key={b.name} style={styles.tableRow}>
                  <View style={[styles.cell, { flexDirection: "row", alignItems: "center", gap: 6 }]}>
                    <View style={[styles.thumb, { width: 22, height: 16, borderRadius: 4 }]}><Ionicons name="image" size={9} color="#94A3B8" /></View>
                    <Text style={styles.cell} numberOfLines={1}>{b.name}</Text>
                  </View>
                  <Text style={styles.cellMuted} numberOfLines={1}>{b.placement}</Text>
                  <View style={[styles.cell, { flexDirection: "row" }]}>
                    <ToggleSwitch on={b.on} />
                  </View>
                </View>
              ))}
            </View>
          </View>

          {/* System / Countries / Payments / Alerts */}
          <View style={styles.row4}>
            <View style={[styles.card, { flex: 1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Statut du système</Text>
              </View>
              {SYSTEM_STATUS.map((s) => (
                <View key={s.label} style={styles.statusRow}>
                  <View style={styles.statusDot} />
                  <Text style={styles.statusLabel}>{s.label}</Text>
                  <Text style={styles.statusValue}>{s.value}</Text>
                </View>
              ))}
            </View>

            <View style={[styles.card, { flex: 1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Statistiques par pays</Text>
              </View>
              <View style={styles.mapPlaceholder}>
                <Ionicons name="earth" size={36} color="#475569" />
                <Text style={styles.mapHint}>Carte mondiale</Text>
              </View>
              <View style={{ gap: 4, marginTop: 6 }}>
                {COUNTRIES.map((c) => (
                  <View key={c.name} style={styles.legendItem}>
                    <View style={[styles.legendDot, { backgroundColor: c.color }]} />
                    <Text style={styles.legendName}>{c.name}</Text>
                    <Text style={styles.legendVal}>{c.value}</Text>
                  </View>
                ))}
              </View>
            </View>

            <View style={[styles.card, { flex: 1.1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Méthodes de paiement</Text>
                <Text style={styles.linkText}>Voir tout</Text>
              </View>
              {PAYMENTS.map((p) => (
                <View key={p.name} style={styles.payRow}>
                  <Text style={styles.payName}>{p.name}</Text>
                  <Text style={styles.payVal}>{p.value}</Text>
                  <Text style={styles.payAmt}>{p.amount}</Text>
                </View>
              ))}
            </View>

            <View style={[styles.card, { flex: 1.1 }]}>
              <View style={styles.cardHeader}>
                <Text style={styles.cardTitle}>Alertes système</Text>
                <Text style={styles.linkText}>Voir tout</Text>
              </View>
              {ALERTS.map((a, idx) => (
                <View key={idx} style={styles.liveRow}>
                  <View style={[styles.alertIcon, { backgroundColor: a.tint + "22" }]}>
                    <Ionicons name={a.icon} size={11} color={a.tint} />
                  </View>
                  <Text style={[styles.liveLabel, { flex: 1 }]} numberOfLines={2}>{a.label}</Text>
                  <Text style={styles.liveTime}>{a.time}</Text>
                </View>
              ))}
            </View>
          </View>

          <View style={styles.footer}>
            <Text style={styles.footerText}>© 2024 TOTEKA - Tous droits réservés.</Text>
            <View style={{ flexDirection: "row", gap: 16 }}>
              <Text style={styles.footerText}>Version 2.0.0</Text>
              <Text style={styles.footerText}>Documentation</Text>
              <Text style={styles.footerText}>Support</Text>
            </View>
          </View>
        </ScrollView>
      </View>
    </SafeAreaView>
  );
}

function KpiCard({ kpi, styles }: { kpi: any; styles: any }) {
  return (
    <View style={styles.kpi}>
      <View style={styles.kpiTop}>
        <View style={[styles.kpiIcon, { backgroundColor: kpi.tint + "22" }]}>
          <Ionicons name={kpi.icon} size={13} color={kpi.tint} />
        </View>
        <Text style={styles.kpiLabel}>{kpi.label}</Text>
      </View>
      <Text style={styles.kpiValue}>{kpi.value}</Text>
      <Text style={[styles.kpiDelta, kpi.down ? { color: "#F87171" } : null]}>{kpi.delta}</Text>
    </View>
  );
}

function Legend({ color, label }: { color: string; label: string }) {
  return (
    <View style={{ flexDirection: "row", alignItems: "center", gap: 5 }}>
      <View style={{ width: 8, height: 8, borderRadius: 2, backgroundColor: color }} />
      <Text style={{ color: "#94A3B8", fontSize: 9, fontWeight: "700" }}>{label}</Text>
    </View>
  );
}

function LineChart({ styles, sales, orders }: { styles: any; sales: number[]; orders: number[] }) {
  const H = 150;
  const cols = sales.length;
  return (
    <View style={{ height: H, marginTop: 8 }}>
      <View style={styles.chartGrid}>
        {[0, 1, 2, 3, 4].map((i) => <View key={i} style={styles.chartGridLine} />)}
      </View>
      <View style={styles.chartArea}>
        {sales.map((v, i) => (
          <View key={`s-${i}`} style={[styles.chartBar, { height: v * (H - 20), backgroundColor: "#A855F7" + "55", width: (100 / cols / 100) * 14 }]} />
        ))}
      </View>
      <View style={[styles.chartArea, { position: "absolute", left: 0, right: 0, bottom: 0 }]}>
        {orders.map((v, i) => (
          <View key={`o-${i}`} style={[styles.chartBar, { height: v * (H - 20), backgroundColor: "#EC4899" + "44", width: (100 / cols / 100) * 14 }]} />
        ))}
      </View>
      <View style={styles.xLabels}>
        {["01 Mai", "06 Mai", "11 Mai", "16 Mai", "21 Mai", "26 Mai", "31 Mai"].map((d) => (
          <Text key={d} style={styles.xLabel}>{d}</Text>
        ))}
      </View>
    </View>
  );
}

function Donut({ total, segments, styles }: { total: string; segments: { color: string; value: string }[]; styles: any }) {
  // Render concentric ring approximation using overlapping rotated views.
  return (
    <View style={styles.donutWrap}>
      <View style={styles.donutOuter}>
        <View style={[styles.donutSlice, { borderTopColor: segments[0].color, transform: [{ rotate: "0deg" }] }]} />
        <View style={[styles.donutSlice, { borderRightColor: segments[1].color, transform: [{ rotate: "90deg" }] }]} />
        <View style={[styles.donutSlice, { borderBottomColor: segments[2].color, transform: [{ rotate: "180deg" }] }]} />
        <View style={[styles.donutSlice, { borderLeftColor: segments[3].color, transform: [{ rotate: "270deg" }] }]} />
      </View>
      <View style={styles.donutCenter}>
        <Text style={styles.donutValue}>{total}</Text>
        <Text style={styles.donutLabel}>Total</Text>
      </View>
    </View>
  );
}

function TableHeader({ cols, styles }: { cols: string[]; styles: any }) {
  return (
    <View style={styles.tableHead}>
      {cols.map((c) => <Text key={c} style={styles.tableHeadText}>{c}</Text>)}
    </View>
  );
}

function StatusPill({ label, tone, styles }: { label: string; tone: string; styles: any }) {
  const palette: Record<string, { bg: string; fg: string; dot: string }> = {
    ok: { bg: "rgba(52,211,153,0.14)", fg: "#34D399", dot: "#34D399" },
    info: { bg: "rgba(96,165,250,0.14)", fg: "#60A5FA", dot: "#60A5FA" },
    warn: { bg: "rgba(245,158,11,0.14)", fg: "#F59E0B", dot: "#F59E0B" },
    muted: { bg: "rgba(148,163,184,0.16)", fg: "#94A3B8", dot: "#94A3B8" },
    danger: { bg: "rgba(239,68,68,0.16)", fg: "#F87171", dot: "#F87171" },
  };
  const p = palette[tone] || palette.muted;
  return (
    <View style={[styles.pill, { backgroundColor: p.bg }]}>
      <View style={[styles.pillDot, { backgroundColor: p.dot }]} />
      <Text style={[styles.pillText, { color: p.fg }]}>{label}</Text>
    </View>
  );
}

function RowAction({ icon, tone }: { icon: IconName; tone?: "danger" }) {
  return (
    <Pressable accessibilityRole="button" style={{
      width: 22, height: 22, borderRadius: 7, alignItems: "center", justifyContent: "center",
      backgroundColor: tone === "danger" ? "rgba(239,68,68,0.14)" : "rgba(148,163,184,0.10)",
    }}>
      <Ionicons name={icon} size={10} color={tone === "danger" ? "#F87171" : "#94A3B8"} />
    </Pressable>
  );
}

function ToggleSwitch({ on }: { on: boolean }) {
  return (
    <View style={{
      width: 32, height: 18, borderRadius: 999, padding: 2,
      backgroundColor: on ? "#A855F7" : "rgba(148,163,184,0.30)",
      flexDirection: "row", justifyContent: on ? "flex-end" : "flex-start",
    }}>
      <View style={{ width: 14, height: 14, borderRadius: 7, backgroundColor: "#FFFFFF" }} />
    </View>
  );
}

function makeStyles() {
  const PANEL = "#13182A";
  const BORDER = "rgba(148,163,184,0.10)";
  const SUBTEXT = "#94A3B8";
  return StyleSheet.create({
    safe: { flex: 1, backgroundColor: "#0B0F1F" },
    topbar: {
      flexDirection: "row",
      alignItems: "center",
      gap: 12,
      paddingHorizontal: 14,
      paddingVertical: 8,
      backgroundColor: PANEL,
      borderBottomWidth: 1,
      borderBottomColor: BORDER,
    },
    brandRow: { flexDirection: "row", alignItems: "center", gap: 6 },
    brandLogo: {
      width: 22, height: 22, borderRadius: 7, alignItems: "center", justifyContent: "center",
      backgroundColor: "rgba(168,85,247,0.18)",
    },
    brand: { color: "#FFFFFF", fontSize: 13, fontWeight: "900", letterSpacing: 1 },
    iconBtn: { padding: 4 },
    searchWrap: {
      flex: 1,
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      backgroundColor: "rgba(148,163,184,0.06)",
      borderWidth: 1,
      borderColor: BORDER,
      borderRadius: 10,
      paddingHorizontal: 10,
      paddingVertical: 7,
    },
    searchPh: { flex: 1, color: "#64748B", fontSize: 11, fontWeight: "600" },
    kbd: {
      paddingHorizontal: 5, paddingVertical: 2, borderRadius: 4,
      backgroundColor: "rgba(148,163,184,0.12)",
    },
    kbdText: { color: "#94A3B8", fontSize: 9, fontWeight: "800" },
    topActions: { flexDirection: "row", alignItems: "center", gap: 6 },
    iconPill: {
      width: 28, height: 28, borderRadius: 9, alignItems: "center", justifyContent: "center",
      backgroundColor: "rgba(148,163,184,0.06)", borderWidth: 1, borderColor: BORDER,
      position: "relative",
    },
    dotBadge: {
      position: "absolute", top: -3, right: -3, minWidth: 13, height: 13, paddingHorizontal: 3,
      borderRadius: 999, backgroundColor: "#EC4899", alignItems: "center", justifyContent: "center",
    },
    dotBadgeText: { color: "#FFFFFF", fontSize: 8, fontWeight: "900" },
    langPill: {
      flexDirection: "row", alignItems: "center", gap: 4,
      paddingHorizontal: 8, paddingVertical: 5, borderRadius: 9,
      backgroundColor: "rgba(148,163,184,0.06)", borderWidth: 1, borderColor: BORDER,
    },
    langText: { color: "#E2E8F0", fontSize: 10, fontWeight: "800" },
    adminChip: {
      flexDirection: "row", alignItems: "center", gap: 7,
      paddingHorizontal: 7, paddingVertical: 4, borderRadius: 9,
      backgroundColor: "rgba(148,163,184,0.06)", borderWidth: 1, borderColor: BORDER,
    },
    adminAvatar: { width: 22, height: 22, borderRadius: 7, backgroundColor: "#1F1B2E" },
    adminName: { color: "#FFFFFF", fontSize: 10, fontWeight: "800" },
    adminRole: { color: "#94A3B8", fontSize: 8, fontWeight: "600" },

    sidebar: {
      width: 200,
      backgroundColor: PANEL,
      borderRightWidth: 1,
      borderRightColor: BORDER,
      paddingHorizontal: 8,
    },
    navSectionTitle: {
      color: "#475569", fontSize: 8.5, fontWeight: "900", letterSpacing: 1.2,
      paddingHorizontal: 8, paddingTop: 8, paddingBottom: 4,
    },
    navItem: {
      flexDirection: "row", alignItems: "center", gap: 8,
      paddingHorizontal: 8, paddingVertical: 7, borderRadius: 8, marginBottom: 1,
    },
    navItemActive: { backgroundColor: "rgba(168,85,247,0.14)" },
    navLabel: { flex: 1, color: SUBTEXT, fontSize: 10.5, fontWeight: "600" },
    navLabelActive: { color: "#FFFFFF", fontWeight: "800" },
    proCard: {
      marginTop: 6, marginHorizontal: 4, padding: 10, borderRadius: 12,
      backgroundColor: "rgba(168,85,247,0.10)", borderWidth: 1, borderColor: "rgba(168,85,247,0.25)",
    },
    proHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    proTitle: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
    proSub: { color: SUBTEXT, fontSize: 9, marginTop: 2, marginBottom: 8 },
    proBtn: { borderRadius: 8, overflow: "hidden" },
    proBtnBg: { paddingVertical: 6, alignItems: "center", justifyContent: "center" },
    proBtnText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },

    main: { flex: 1 },
    pageHeader: {
      flexDirection: "row", alignItems: "center", justifyContent: "space-between",
      marginBottom: 12, flexWrap: "wrap", gap: 8,
    },
    pageTitle: { color: "#FFFFFF", fontSize: 16, fontWeight: "900" },
    pageSub: { color: SUBTEXT, fontSize: 10, fontWeight: "600", marginTop: 2 },
    pageActions: { flexDirection: "row", gap: 6 },
    btnGhost: {
      flexDirection: "row", alignItems: "center", gap: 5,
      paddingHorizontal: 10, paddingVertical: 6, borderRadius: 8,
      backgroundColor: "rgba(148,163,184,0.08)", borderWidth: 1, borderColor: BORDER,
    },
    btnGhostText: { color: "#E2E8F0", fontSize: 10, fontWeight: "700" },
    btnPrimary: {
      flexDirection: "row", alignItems: "center", gap: 5,
      paddingHorizontal: 10, paddingVertical: 6, borderRadius: 8,
      backgroundColor: "#7C3AED",
    },
    btnPrimaryText: { color: "#FFFFFF", fontSize: 10, fontWeight: "800" },

    kpiGrid: { flexDirection: "row", flexWrap: "wrap", gap: 10, marginBottom: 12 },
    kpi: {
      flexBasis: "15.5%",
      flexGrow: 1,
      minWidth: 140,
      padding: 10,
      borderRadius: 12,
      backgroundColor: PANEL,
      borderWidth: 1, borderColor: BORDER,
    },
    kpiTop: { flexDirection: "row", alignItems: "center", gap: 6, marginBottom: 4 },
    kpiIcon: { width: 24, height: 24, borderRadius: 7, alignItems: "center", justifyContent: "center" },
    kpiLabel: { color: SUBTEXT, fontSize: 9.5, fontWeight: "700", flex: 1 },
    kpiValue: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
    kpiDelta: { color: "#34D399", fontSize: 9, fontWeight: "800", marginTop: 3 },

    row2: { flexDirection: "row", gap: 10, marginBottom: 12, flexWrap: "wrap" },
    row3: { flexDirection: "row", gap: 10, marginBottom: 12, flexWrap: "wrap" },
    row4: { flexDirection: "row", gap: 10, marginBottom: 12, flexWrap: "wrap" },

    card: {
      backgroundColor: PANEL, borderRadius: 12, borderWidth: 1, borderColor: BORDER,
      padding: 10, minWidth: 240,
    },
    cardHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", marginBottom: 6 },
    cardTitle: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" },
    linkText: { color: "#A855F7", fontSize: 10, fontWeight: "800" },
    menuPill: {
      flexDirection: "row", alignItems: "center", gap: 4,
      paddingHorizontal: 7, paddingVertical: 3, borderRadius: 7,
      backgroundColor: "rgba(148,163,184,0.10)",
    },
    menuPillText: { color: SUBTEXT, fontSize: 9, fontWeight: "800" },

    legendRow: { flexDirection: "row", gap: 12, marginTop: 4 },
    legendItem: { flexDirection: "row", alignItems: "center", gap: 6 },
    legendDot: { width: 7, height: 7, borderRadius: 999 },
    legendName: { flex: 1, color: "#CBD5F5", fontSize: 9.5, fontWeight: "700" },
    legendVal: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "800" },
    legendAmt: { color: SUBTEXT, fontSize: 9, fontWeight: "700", marginLeft: 8 },

    chartGrid: { ...StyleSheet.absoluteFillObject, justifyContent: "space-between", paddingTop: 4, paddingBottom: 18 },
    chartGridLine: { height: 1, backgroundColor: "rgba(148,163,184,0.08)" },
    chartArea: { flexDirection: "row", alignItems: "flex-end", justifyContent: "space-between", flex: 1, paddingBottom: 18 },
    chartBar: { borderRadius: 2 },
    xLabels: { flexDirection: "row", justifyContent: "space-between", marginTop: 4 },
    xLabel: { color: SUBTEXT, fontSize: 8.5, fontWeight: "700" },

    donutRow: { flexDirection: "row", gap: 12, alignItems: "center", marginTop: 6 },
    donutWrap: { width: 110, height: 110, alignItems: "center", justifyContent: "center" },
    donutOuter: {
      width: 110, height: 110, borderRadius: 55,
      borderWidth: 14, borderColor: "rgba(148,163,184,0.10)",
      position: "relative",
    },
    donutSlice: {
      position: "absolute", top: -14, left: -14, right: -14, bottom: -14,
      borderRadius: 999, borderWidth: 14, borderColor: "transparent",
    },
    donutCenter: { position: "absolute", alignItems: "center" },
    donutValue: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
    donutLabel: { color: SUBTEXT, fontSize: 9, fontWeight: "700", marginTop: 1 },

    tableHead: {
      flexDirection: "row", paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: BORDER, marginBottom: 2,
    },
    tableHeadText: { flex: 1, color: SUBTEXT, fontSize: 9, fontWeight: "800", letterSpacing: 0.4, textTransform: "uppercase" },
    tableRow: {
      flexDirection: "row", paddingVertical: 7, alignItems: "center",
      borderBottomWidth: 1, borderBottomColor: "rgba(148,163,184,0.05)",
    },
    cell: { flex: 1, color: "#E2E8F0", fontSize: 10, fontWeight: "700" },
    cellMono: { color: "#A855F7", fontSize: 9.5, fontWeight: "900" },
    cellStrong: { color: "#FFFFFF", fontWeight: "900" },
    cellMuted: { flex: 1, color: SUBTEXT, fontSize: 10, fontWeight: "600" },
    thumb: {
      width: 26, height: 26, borderRadius: 6, backgroundColor: "rgba(148,163,184,0.10)",
      alignItems: "center", justifyContent: "center",
    },
    avatarSm: {
      width: 22, height: 22, borderRadius: 999, backgroundColor: "#1F1B2E",
      alignItems: "center", justifyContent: "center",
    },
    avatarSmText: { color: "#A855F7", fontSize: 10, fontWeight: "900" },

    pill: {
      flexDirection: "row", alignItems: "center", gap: 5,
      paddingHorizontal: 7, paddingVertical: 3, borderRadius: 999, alignSelf: "flex-start",
    },
    pillDot: { width: 6, height: 6, borderRadius: 999 },
    pillText: { fontSize: 9, fontWeight: "900" },

    typePill: {
      paddingHorizontal: 7, paddingVertical: 2, borderRadius: 6, borderWidth: 1, alignSelf: "flex-start",
    },
    typePillText: { fontSize: 9, fontWeight: "900" },

    livePulse: {
      width: 14, height: 14, borderRadius: 999, alignItems: "center", justifyContent: "center",
      backgroundColor: "rgba(52,211,153,0.18)",
    },
    livePulseDot: { width: 6, height: 6, borderRadius: 999, backgroundColor: "#34D399" },
    liveRow: {
      flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 6,
      borderBottomWidth: 1, borderBottomColor: "rgba(148,163,184,0.05)",
    },
    liveDot: { width: 7, height: 7, borderRadius: 999, marginTop: 4 },
    liveLabel: { color: "#E2E8F0", fontSize: 10, fontWeight: "700" },
    liveSub: { color: SUBTEXT, fontSize: 9, fontWeight: "600", marginTop: 1 },
    liveTime: { color: SUBTEXT, fontSize: 8.5, fontWeight: "700" },

    statusRow: {
      flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 7,
      borderBottomWidth: 1, borderBottomColor: "rgba(148,163,184,0.05)",
    },
    statusDot: { width: 7, height: 7, borderRadius: 999, backgroundColor: "#34D399" },
    statusLabel: { flex: 1, color: "#E2E8F0", fontSize: 10, fontWeight: "700" },
    statusValue: { color: "#34D399", fontSize: 9.5, fontWeight: "800" },

    mapPlaceholder: {
      height: 90, borderRadius: 10, alignItems: "center", justifyContent: "center",
      backgroundColor: "rgba(148,163,184,0.05)", borderWidth: 1, borderColor: BORDER,
    },
    mapHint: { color: SUBTEXT, fontSize: 9, fontWeight: "700", marginTop: 4 },

    payRow: {
      flexDirection: "row", alignItems: "center", paddingVertical: 7,
      borderBottomWidth: 1, borderBottomColor: "rgba(148,163,184,0.05)",
    },
    payName: { flex: 1.2, color: "#E2E8F0", fontSize: 10, fontWeight: "700" },
    payVal: { width: 50, color: "#A855F7", fontSize: 10, fontWeight: "900" },
    payAmt: { flex: 1, color: SUBTEXT, fontSize: 9.5, fontWeight: "700", textAlign: "right" },

    alertIcon: {
      width: 26, height: 26, borderRadius: 8, alignItems: "center", justifyContent: "center",
    },

    footer: {
      flexDirection: "row", justifyContent: "space-between", alignItems: "center",
      paddingTop: 14, marginTop: 6, borderTopWidth: 1, borderTopColor: BORDER,
    },
    footerText: { color: SUBTEXT, fontSize: 9.5, fontWeight: "700" },
  });
}
