import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import * as ImagePicker from "expo-image-picker";
import { ActivityIndicator, Image, Platform, Pressable, ScrollView, StyleSheet, Switch, Text, TextInput, View } from "react-native";

import { useTheme } from "../../context/ThemeContext";
import { useAuth } from "../../auth/AuthContext";
import { resolvePhotoUri, VENDOR_FALLBACK_AVATAR } from "../../utils/userPhoto";
import { apiPostMultipart } from "../../api/http";

type Tab = "boutique" | "paiement" | "notif" | "compte" | "securite" | "integrations";

const PAYMENTS = [
  { id: "stripe", name: "Stripe", desc: "CB, Apple Pay, Google Pay", icon: "card", color: "#635BFF", linked: false },
  { id: "paypal", name: "PayPal", desc: "Compte & cartes", icon: "logo-paypal", color: "#003087", linked: false },
  { id: "wave", name: "Wave Money", desc: "Mobile Money Afrique", icon: "phone-portrait", color: "#1DCFF8", linked: false },
  { id: "om", name: "Orange Money", desc: "FCFA, MAD", icon: "phone-portrait", color: "#FF6600", linked: false },
  { id: "wire", name: "Virement bancaire", desc: "IBAN / SWIFT", icon: "business", color: "#7C3AED", linked: false },
];

const INTEGRATIONS = [
  { id: "shopify", name: "Shopify Sync", desc: "Importer le catalogue", icon: "storefront", color: "#95BF47", linked: false },
  { id: "ga", name: "Google Analytics 4", desc: "Suivi visiteurs", icon: "stats-chart", color: "#F9AB00", linked: false },
  { id: "fbpix", name: "Meta Pixel", desc: "Retargeting Ads", icon: "logo-facebook", color: "#1877F2", linked: false },
  { id: "klav", name: "Klaviyo", desc: "Newsletters & SMS", icon: "mail", color: "#000000", linked: false },
  { id: "zap", name: "Zapier", desc: "Automatisations", icon: "flash", color: "#FF4A00", linked: false },
];

const SESSIONS = [
  { device: "iPhone 15 Pro · Paris", current: true, when: "À l'instant" },
  { device: "MacBook Pro · Paris", current: false, when: "Hier · 18:42" },
  { device: "Chrome · Lille", current: false, when: "Il y a 3 j" },
];

export default function ConfigScreen() {
  const { mode } = useTheme();
  const { user, profile, sessionId, refreshProfile, refreshMyBoutique } = useAuth();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [tab, setTab] = useState<Tab>("boutique");
  const [brandingBusy, setBrandingBusy] = useState<"logo" | "banner" | null>(null);
  const [brandingMessage, setBrandingMessage] = useState<string | null>(null);

  const changeBranding = async (target: "logo" | "banner") => {
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      setBrandingMessage("Autorisez l'acces aux photos pour personnaliser la boutique.");
      return;
    }
    const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: "images", quality: 0.9, allowsEditing: true, aspect: target === "logo" ? [1, 1] : [16, 7] });
    if (result.canceled || !result.assets[0]) return;
    const asset = result.assets[0];
    const formData = new FormData();
    formData.append("boutique_id", String(user?.boutique_id || (profile as any)?.vendor?.boutique?.id || 0));
    formData.append("target", target);
    formData.append("file", { uri: asset.uri, name: asset.fileName || `${target}-${Date.now()}.jpg`, type: asset.mimeType || "image/jpeg" } as any);
    setBrandingBusy(target);
    setBrandingMessage(null);
    const response = await apiPostMultipart<{ success?: boolean; error?: string }>("/nouru_/app/api_php/api_vendor_branding.php", formData, { sessionId, timeoutMs: 20000 });
    setBrandingBusy(null);
    if (!response.ok || !response.data?.success) {
      setBrandingMessage(response.ok ? response.data?.error || "Image non enregistree." : response.error);
      return;
    }
    await Promise.all([refreshProfile(), refreshMyBoutique()]);
    setBrandingMessage(target === "logo" ? "Logo mis a jour." : "Banniere mise a jour.");
  };

  return (
    <View style={styles.wrap}>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.hScroll} contentContainerStyle={styles.tabBar}>
        <TabBtn icon="storefront" label="Boutique" active={tab === "boutique"} onPress={() => setTab("boutique")} />
        <TabBtn icon="card" label="Paiement" active={tab === "paiement"} onPress={() => setTab("paiement")} />
        <TabBtn icon="notifications" label="Notif." active={tab === "notif"} onPress={() => setTab("notif")} />
        <TabBtn icon="person-circle" label="Compte" active={tab === "compte"} onPress={() => setTab("compte")} />
        <TabBtn icon="shield-checkmark" label="Sécurité" active={tab === "securite"} onPress={() => setTab("securite")} />
        <TabBtn icon="extension-puzzle" label="Intégr." active={tab === "integrations"} onPress={() => setTab("integrations")} />
      </ScrollView>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        {tab === "boutique" ? <BoutiqueView styles={styles} user={user} profile={profile} busy={brandingBusy} message={brandingMessage} onChangeBranding={changeBranding} /> : null}
        {tab === "paiement" ? <PaymentView styles={styles} profile={profile} /> : null}
        {tab === "notif" ? <NotifView styles={styles} /> : null}
        {tab === "compte" ? <AccountView styles={styles} user={user} profile={profile} /> : null}
        {tab === "securite" ? <SecurityView styles={styles} user={user} profile={profile} /> : null}
        {tab === "integrations" ? <IntegrationsView styles={styles} profile={profile} /> : null}
      </ScrollView>
    </View>
  );
}

function BoutiqueView({ styles, user, profile, busy, message, onChangeBranding }: { styles: ReturnType<typeof makeStyles>; user: any; profile: any; busy: "logo" | "banner" | null; message: string | null; onChangeBranding: (target: "logo" | "banner") => void }) {
  const shopName = user?.nom_boutique || profile?.vendor?.boutique?.name || "Ma boutique";
  const publicEmail = profile?.email || user?.email || "";
  const phone = profile?.phone || user?.phone || "";
  const city = profile?.city || profile?.delivery_city || "";
  const country = profile?.country || profile?.delivery_country || "";
  const address = [profile?.delivery_address, profile?.delivery_commune, city, country].filter(Boolean).join(", ");
  const logo = resolvePhotoUri(profile?.vendor?.boutique?.logo_url || profile?.vendor?.boutique?.logo || user?.photo || profile?.photo, VENDOR_FALLBACK_AVATAR);
  const banner = profile?.vendor?.boutique?.banner_url || "";
  return (
    <>
      <View style={styles.profileCard}>
        <Image source={{ uri: logo }} style={styles.profileLogo} />
        <View style={{ flex: 1 }}>
          <Text style={styles.profileName}>{shopName}</Text>
          <Text style={styles.profileMeta}>{user?.type_user === "fournisseur" ? "Fournisseur" : "Compte"} · {profile?.email_verified ? "E-mail vérifié" : "E-mail à vérifier"}</Text>
          <Pressable accessibilityRole="button" onPress={() => onChangeBranding("logo")} disabled={!!busy} style={styles.changeBtn}>
            <Ionicons name="camera" size={9} color="#A855F7" />
            <Text style={styles.changeBtnText}>{busy === "logo" ? "Enregistrement..." : "Changer le logo"}</Text>
          </Pressable>
        </View>
      </View>

      <Pressable accessibilityRole="button" onPress={() => onChangeBranding("banner")} disabled={!!busy} style={styles.brandBanner}>
        {banner ? <Image source={{ uri: banner }} style={styles.brandBannerImage} /> : <Ionicons name="image-outline" size={28} color={styles._muted} />}
        <View style={styles.brandBannerAction}>
          {busy === "banner" ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name="camera-outline" size={14} color="#FFFFFF" />}
          <Text style={styles.brandBannerText}>{busy === "banner" ? "Enregistrement..." : "Changer la banniere"}</Text>
        </View>
      </Pressable>
      {message ? <Text style={styles.brandingMessage}>{message}</Text> : null}

      <Field label="Nom de la boutique" value={shopName} styles={styles} />
      <Field label="Slug URL" value={String(shopName).toLowerCase().replace(/[^a-z0-9@]+/g, "-")} prefix="nouru.com/" styles={styles} />
      <Field label="Description courte" value={profile?.vendor?.boutique?.description || "Décrivez votre boutique pour rassurer les clients."} multiline styles={styles} />
      <Field label="E-mail public" value={publicEmail} icon="mail" styles={styles} />
      <Field label="Téléphone WhatsApp" value={phone || "Non renseigné"} icon="logo-whatsapp" styles={styles} />
      <Field label="Adresse de retrait" value={address || "Adresse non renseignée"} icon="location" styles={styles} />

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Apparence & langue</Text>
        <SelectRow icon="color-palette" label="Thème vitrine" value="Violet Premium" />
        <SelectRow icon="globe" label="Langue par défaut" value="Français (FR)" />
        <SelectRow icon="logo-euro" label="Devise" value="EUR — Euro" />
      </View>
    </>
  );
}

function hasConnectedIntegration(profile: any, id: string) {
  const sources = [profile?.payment_methods, profile?.payment_accounts, profile?.integrations, profile?.connected_integrations];
  return sources.some((source) => {
    if (Array.isArray(source)) {
      return source.some((item) => String(typeof item === "string" ? item : item?.id || item?.provider || "").toLowerCase() === id);
    }
    if (source && typeof source === "object") {
      return Boolean(source[id]?.connected || source[id]?.linked || source[id]?.active || source[id] === true);
    }
    return false;
  });
}

function PaymentView({ styles, profile }: { styles: ReturnType<typeof makeStyles>; profile: any }) {
  const balance = Number(profile?.vendor?.wallet?.available_balance ?? profile?.available_balance ?? profile?.balance ?? 0);
  const balanceText = Number.isFinite(balance) ? `${balance.toLocaleString("fr-FR", { maximumFractionDigits: 0 })} FC` : "0 FC";
  return (
    <>
      <LinearGradient colors={["#22C55E", "#06B6D4"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
        <Text style={styles.heroEyebrow}>SOLDE DISPONIBLE</Text>
        <Text style={styles.heroTitle}>{balanceText}</Text>
        <View style={styles.heroRow}>
          <Pressable accessibilityRole="button" style={styles.heroBtn}>
            <Ionicons name="cash" size={11} color="#FFFFFF" />
            <Text style={styles.heroBtnText}>Retirer</Text>
          </Pressable>
          <Pressable accessibilityRole="button" style={[styles.heroBtn, { backgroundColor: "rgba(255,255,255,0.16)" }]}>
            <Ionicons name="time" size={11} color="#FFFFFF" />
            <Text style={styles.heroBtnText}>Historique</Text>
          </Pressable>
        </View>
      </LinearGradient>

      <Text style={styles.sectionLabel}>MOYENS D'ENCAISSEMENT</Text>
      {PAYMENTS.map((p) => {
        const linked = p.linked || hasConnectedIntegration(profile, p.id);
        return (
        <View key={p.id} style={styles.payRow}>
          <View style={[styles.payIcon, { backgroundColor: `${p.color}22` }]}>
            <Ionicons name={p.icon as any} size={14} color={p.color} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.payName}>{p.name}</Text>
            <Text style={styles.paySub}>{p.desc}</Text>
          </View>
          {linked ? (
            <View style={styles.linkPill}><Ionicons name="checkmark-circle" size={9} color="#22C55E" /><Text style={styles.linkText}>LIÉ</Text></View>
          ) : (
            <Pressable accessibilityRole="button" style={styles.connectBtn}><Text style={styles.connectText}>Connecter</Text></Pressable>
          )}
        </View>
      );})}

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Paramètres de virement</Text>
        <Field label="IBAN" value={profile?.vendor?.bank?.iban || profile?.bank_iban || "Non configure"} icon="card" styles={styles} />
        <Field label="BIC / SWIFT" value={profile?.vendor?.bank?.bic || profile?.bank_bic || "Non configure"} icon="business" styles={styles} />
        <SelectRow icon="calendar" label="Fréquence de virement" value={profile?.payout_frequency || "Non configure"} />
        <SelectRow icon="cash" label="Seuil minimum" value={profile?.payout_minimum ? `${profile.payout_minimum} FC` : "Non configure"} />
      </View>
    </>
  );
}

function NotifView({ styles }: { styles: ReturnType<typeof makeStyles> }) {
  return (
    <>
      <Text style={styles.sectionLabel}>NOTIFICATIONS PUSH</Text>
      <Toggle label="Nouvelle commande" sub="Push instantané" defaultV={true} />
      <Toggle label="Paiement reçu" sub="Confirmation Stripe / PayPal" defaultV={true} />
      <Toggle label="Avis client" sub="Tout nouvel avis 1-5 étoiles" defaultV={true} />
      <Toggle label="Stock bas" sub="Alerte si stock < 5 unités" defaultV={true} />
      <Toggle label="Litige ouvert" sub="Réclamation client" defaultV={true} />

      <Text style={styles.sectionLabel}>E-MAILS QUOTIDIENS</Text>
      <Toggle label="Résumé du jour" sub="Reçu chaque soir à 21h" defaultV={true} />
      <Toggle label="Rapport hebdo" sub="Tous les lundis matin" defaultV={true} />
      <Toggle label="Newsletter Nourú" sub="Nouveautés & conseils vendeurs" defaultV={false} />

      <Text style={styles.sectionLabel}>SMS & WHATSAPP</Text>
      <Toggle label="SMS commandes urgentes" sub="Si > 200 €" defaultV={false} />
      <Toggle label="WhatsApp Business" sub="Réponses clients automatiques" defaultV={true} />
    </>
  );
}

function AccountView({ styles, user, profile }: { styles: ReturnType<typeof makeStyles>; user: any; profile: any }) {
  const fullName = profile?.full_name || profile?.display_name || user?.name || "Compte NOURU";
  const email = profile?.email || user?.email || "";
  const phone = profile?.phone || user?.phone || "";
  return (
    <>
      <Field label="Nom complet" value={fullName} icon="person" styles={styles} />
      <Field label="E-mail de connexion" value={email} icon="mail" styles={styles} />
      <Field label="Téléphone" value={phone || "Non renseigné"} icon="call" styles={styles} />

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Statut & vérification</Text>
        <View style={styles.statusRow}>
          <View style={[styles.statusBadge, { backgroundColor: "rgba(34,197,94,0.18)" }]}>
            <Ionicons name="checkmark-circle" size={11} color="#22C55E" />
            <Text style={[styles.statusText, { color: "#22C55E" }]}>{profile?.vendor?.boutique?.kyc_status === "verified" ? "IDENTITÉ VÉRIFIÉE" : "IDENTITÉ À VÉRIFIER"}</Text>
          </View>
          <Text style={styles.subText}>{profile?.vendor?.boutique?.kyc_status || "KYC non finalisé"}</Text>
        </View>
        <SelectRow icon="ribbon" label="Plan d'abonnement" value={profile?.vendor?.plan || profile?.plan || "Standard"} />
        <SelectRow icon="document-text" label="Documents (KBIS, CNI)" value={profile?.vendor?.boutique?.kyc_status || "Non finalise"} />
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Préférences</Text>
        <Toggle label="Mode sombre automatique" sub="Suit le système" defaultV={true} />
        <Toggle label="Suggestions IA" sub="Aide à la rédaction de fiches" defaultV={true} />
        <Toggle label="Données analytics anonymes" sub="Améliorer la plateforme" defaultV={true} />
      </View>

      <Pressable accessibilityRole="button" style={styles.dangerBtn}>
        <Ionicons name="trash" size={11} color="#EF4444" />
        <Text style={styles.dangerText}>Supprimer mon compte</Text>
      </Pressable>
    </>
  );
}

function SecurityView({ styles, user, profile }: { styles: ReturnType<typeof makeStyles>; user: any; profile: any }) {
  const sessions = Array.isArray(profile?.sessions) && profile.sessions.length > 0
    ? profile.sessions.map((s: any) => ({
        device: s.device_name || s.device || s.os || "Appareil connecte",
        current: Boolean(s.current || s.is_current),
        when: s.last_activity || s.created_at || "Session active",
      }))
    : [{ device: `${Platform.OS} - ${user?.name || "Session actuelle"}`, current: true, when: "Connecte maintenant" }];
  return (
    <>
      <View style={styles.card}>
        <Text style={styles.cardTitle}>Authentification</Text>
        <Toggle label="Double authentification (2FA)" sub="Code par SMS ou application" defaultV={true} />
        <Toggle label="Connexion biométrique" sub="Face ID / Touch ID" defaultV={true} />
        <Toggle label="Alerte nouvelle connexion" sub="E-mail à chaque login" defaultV={true} />
        <Pressable accessibilityRole="button" style={styles.linkBtn}>
          <Ionicons name="key" size={11} color="#A855F7" />
          <Text style={styles.linkBtnText}>Changer mon mot de passe</Text>
          <Ionicons name="chevron-forward" size={11} color="#A855F7" />
        </Pressable>
      </View>

      <Text style={styles.sectionLabel}>SESSIONS ACTIVES</Text>
      {sessions.map((s: { device: string; current: boolean; when: string }, i: number) => (
        <View key={i} style={styles.sessionRow}>
          <Ionicons name={s.current ? "phone-portrait" : "laptop"} size={13} color={s.current ? "#22C55E" : "#A855F7"} />
          <View style={{ flex: 1 }}>
            <Text style={styles.payName}>{s.device}</Text>
            <Text style={styles.paySub}>{s.when}</Text>
          </View>
          {s.current ? (
            <View style={[styles.linkPill, { backgroundColor: "rgba(34,197,94,0.14)" }]}><Text style={[styles.linkText, { color: "#22C55E" }]}>ACTIVE</Text></View>
          ) : (
            <Pressable accessibilityRole="button" style={styles.revokeBtn}><Text style={styles.revokeText}>Révoquer</Text></Pressable>
          )}
        </View>
      ))}

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Confidentialité & RGPD</Text>
        <Pressable accessibilityRole="button" style={styles.linkBtn}>
          <Ionicons name="download" size={11} color="#A855F7" />
          <Text style={styles.linkBtnText}>Exporter mes données (JSON)</Text>
          <Ionicons name="chevron-forward" size={11} color="#A855F7" />
        </Pressable>
        <Pressable accessibilityRole="button" style={styles.linkBtn}>
          <Ionicons name="document-lock" size={11} color="#A855F7" />
          <Text style={styles.linkBtnText}>Politique de confidentialité</Text>
          <Ionicons name="chevron-forward" size={11} color="#A855F7" />
        </Pressable>
      </View>
    </>
  );
}

function IntegrationsView({ styles, profile }: { styles: ReturnType<typeof makeStyles>; profile: any }) {
  return (
    <>
      <Text style={styles.sectionLabel}>OUTILS CONNECTÉS</Text>
      {INTEGRATIONS.map((i) => {
        const linked = i.linked || hasConnectedIntegration(profile, i.id);
        return (
        <View key={i.id} style={styles.payRow}>
          <View style={[styles.payIcon, { backgroundColor: `${i.color}22` }]}>
            <Ionicons name={i.icon as any} size={14} color={i.color} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.payName}>{i.name}</Text>
            <Text style={styles.paySub}>{i.desc}</Text>
          </View>
          {linked ? (
            <View style={styles.linkPill}><Ionicons name="checkmark-circle" size={9} color="#22C55E" /><Text style={styles.linkText}>LIÉ</Text></View>
          ) : (
            <Pressable accessibilityRole="button" style={styles.connectBtn}><Text style={styles.connectText}>Connecter</Text></Pressable>
          )}
        </View>
      );})}

      <View style={styles.card}>
        <Text style={styles.cardTitle}>API développeur</Text>
        <Field label="Clé publique" value={profile?.api_public_key ? String(profile.api_public_key).replace(/^(.{6}).*(.{4})$/, "$1...$2") : "Non generee"} icon="key" styles={styles} />
        <Field label="Webhook URL" value={profile?.webhook_url || "Non configure"} icon="link" styles={styles} />
        <Pressable accessibilityRole="button" style={styles.linkBtn}>
          <Ionicons name="refresh" size={11} color="#A855F7" />
          <Text style={styles.linkBtnText}>Creer / regenerer la cle secrete</Text>
        </Pressable>
      </View>
    </>
  );
}

function TabBtn({ icon, label, active, onPress }: { icon: any; label: string; active: boolean; onPress: () => void }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={[s.tab, active && s.tabActive]}>
      <Ionicons name={icon} size={8} color={active ? "#FFFFFF" : s._muted} />
      <Text style={[s.tabText, active && { color: "#FFFFFF" }]}>{label}</Text>
    </Pressable>
  );
}

function Field({ label, value, prefix, multiline, icon, styles }: { label: string; value: string; prefix?: string; multiline?: boolean; icon?: any; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.field}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <View style={[styles.fieldBox, multiline && { minHeight: 56, alignItems: "flex-start", paddingVertical: 6 }]}>
        {icon ? <Ionicons name={icon} size={11} color={styles._muted} /> : null}
        {prefix ? <Text style={styles.fieldPrefix}>{prefix}</Text> : null}
        <TextInput defaultValue={value} multiline={multiline} style={styles.fieldInput} placeholderTextColor={styles._muted} />
      </View>
    </View>
  );
}

function SelectRow({ icon, label, value }: { icon: any; label: string; value: string }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  return (
    <Pressable accessibilityRole="button" style={s.selectRow}>
      <Ionicons name={icon} size={11} color="#A855F7" />
      <Text style={s.selectLabel}>{label}</Text>
      <Text style={s.selectValue} numberOfLines={1}>{value}</Text>
      <Ionicons name="chevron-forward" size={11} color={s._muted} />
    </Pressable>
  );
}

function Toggle({ label, sub, defaultV }: { label: string; sub: string; defaultV: boolean }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  const [v, setV] = useState(defaultV);
  return (
    <View style={s.toggleRow}>
      <View style={{ flex: 1 }}>
        <Text style={s.toggleLabel}>{label}</Text>
        <Text style={s.toggleSub}>{sub}</Text>
      </View>
      <Switch value={v} onValueChange={setV} trackColor={{ false: "#52525B", true: "#7C3AED" }} thumbColor="#FFFFFF" />
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.06)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.55)" : "#7A7A8A";
  const subtle = isDark ? "rgba(255,255,255,0.04)" : "#F1F1F6";
  return StyleSheet.create({
    _muted: muted as any,
    wrap: { flex: 1, paddingTop: 0 },
    hScroll: { flexGrow: 0, flexShrink: 0 },
    tabBar: { paddingHorizontal: 6, paddingTop: 0, paddingBottom: 2, gap: 3 },
    tab: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    tabActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    tabText: { color: text, fontSize: 8, fontWeight: "900" },
    scroll: { padding: 8, gap: 8, paddingBottom: 80 },
    sectionLabel: { color: muted, fontSize: 9, fontWeight: "900", letterSpacing: 1, marginTop: 2 },
    profileCard: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, borderColor: border },
    profileLogo: { width: 52, height: 52, borderRadius: 14, backgroundColor: subtle },
    profileName: { color: text, fontSize: 13, fontWeight: "900" },
    profileMeta: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    changeBtn: { alignSelf: "flex-start", flexDirection: "row", alignItems: "center", gap: 4, marginTop: 6, paddingHorizontal: 7, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.14)", borderWidth: 1, borderColor: "rgba(168,85,247,0.4)" },
    changeBtnText: { color: "#A855F7", fontSize: 9, fontWeight: "900" },
    brandBanner: { height: 150, borderRadius: 12, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    brandBannerImage: { width: "100%", height: "100%", resizeMode: "cover" },
    brandBannerAction: { position: "absolute", left: 10, bottom: 10, flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 10, paddingVertical: 7, borderRadius: 10, backgroundColor: "rgba(15,23,42,0.78)" },
    brandBannerText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
    brandingMessage: { color: "#A855F7", fontSize: 10.5, fontWeight: "800" },
    field: { gap: 3 },
    fieldLabel: { color: muted, fontSize: 8.5, fontWeight: "900", letterSpacing: 0.4 },
    fieldBox: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 9, height: 34, borderRadius: 10, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    fieldPrefix: { color: muted, fontSize: 10, fontWeight: "700" },
    fieldInput: { flex: 1, color: text, fontSize: 10.5, fontWeight: "700", paddingVertical: 0 },
    card: { backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, borderColor: border, padding: 10, gap: 6 },
    cardTitle: { color: text, fontSize: 11, fontWeight: "900" },
    selectRow: { flexDirection: "row", alignItems: "center", gap: 6, paddingVertical: 5 },
    selectLabel: { color: text, fontSize: 10.5, fontWeight: "800", flex: 1 },
    selectValue: { color: muted, fontSize: 9.5, fontWeight: "700", maxWidth: "55%" },
    hero: { borderRadius: 12, padding: 10, gap: 4 },
    heroEyebrow: { color: "rgba(255,255,255,0.85)", fontSize: 9, fontWeight: "900", letterSpacing: 1.2 },
    heroTitle: { color: "#FFFFFF", fontSize: 20, fontWeight: "900" },
    heroRow: { flexDirection: "row", gap: 6, marginTop: 6 },
    heroBtn: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999, backgroundColor: "#FFFFFF22" },
    heroBtnText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
    payRow: { flexDirection: "row", alignItems: "center", gap: 8, padding: 9, borderRadius: 11, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    payIcon: { width: 32, height: 32, borderRadius: 10, alignItems: "center", justifyContent: "center" },
    payName: { color: text, fontSize: 11, fontWeight: "900" },
    paySub: { color: muted, fontSize: 9, fontWeight: "700", marginTop: 1 },
    linkPill: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999, backgroundColor: "rgba(34,197,94,0.14)" },
    linkText: { color: "#22C55E", fontSize: 8, fontWeight: "900", letterSpacing: 0.3 },
    connectBtn: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, backgroundColor: "#7C3AED" },
    connectText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900" },
    toggleRow: { flexDirection: "row", alignItems: "center", gap: 8, padding: 9, borderRadius: 11, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    toggleLabel: { color: text, fontSize: 10.5, fontWeight: "800" },
    toggleSub: { color: muted, fontSize: 9, fontWeight: "600", marginTop: 1 },
    statusRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    statusBadge: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 7, paddingVertical: 3, borderRadius: 999 },
    statusText: { fontSize: 9, fontWeight: "900", letterSpacing: 0.3 },
    subText: { color: muted, fontSize: 9, fontWeight: "700" },
    dangerBtn: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 11, borderRadius: 11, borderWidth: 1, borderColor: "rgba(239,68,68,0.4)" },
    dangerText: { color: "#EF4444", fontSize: 10.5, fontWeight: "900" },
    linkBtn: { flexDirection: "row", alignItems: "center", gap: 6, paddingVertical: 7 },
    linkBtnText: { color: "#A855F7", fontSize: 10.5, fontWeight: "800", flex: 1 },
    sessionRow: { flexDirection: "row", alignItems: "center", gap: 8, padding: 9, borderRadius: 11, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    revokeBtn: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, backgroundColor: "rgba(239,68,68,0.14)", borderWidth: 1, borderColor: "rgba(239,68,68,0.4)" },
    revokeText: { color: "#EF4444", fontSize: 9, fontWeight: "900" },
  });
}
