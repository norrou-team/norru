import React, { useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import * as ImagePicker from "expo-image-picker";
import {
  ActivityIndicator,
  Alert,
  Image,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";

import { useAuth } from "../../auth/AuthContext";
import { apiGetJson, apiPostJson, apiPostMultipart } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { useTheme } from "../../context/ThemeContext";
import {
  deleteVendorFollower,
  deleteVendorSlider,
  fetchVendorMarketing,
  saveVendorSlider,
  saveVendorSocials,
  sendVendorAudienceMessage,
  type MarketingFollower,
  type MarketingSlider,
  type MarketingSocial,
  type VendorMarketingData,
} from "../../api/vendorAdmin";
import { useVendorAdminSection } from "../../hooks/useVendorAdminSection";
import type { ConversationLaunchTarget } from "../ConversationsScreen";
import {
  fetchAffiliateWallet,
  fetchCommerceRealtimeToken,
  updateVendorAffiliate,
  updateVendorProductAffiliate,
  type VendorAffiliate,
  type VendorAffiliateProduct,
} from "../../api/affiliateWallet";
import { resolvePhotoUri } from "../../utils/userPhoto";
import { getLiveSocket } from "../../realtime/socketClient";

type Tab = "followers" | "affiliates" | "ambassadors" | "social" | "campaigns" | "messages";
type MarketingAudience = "followers" | "birthdays" | "new_users";

const TABS: { key: Tab; label: string; icon: keyof typeof Ionicons.glyphMap }[] = [
  { key: "followers", label: "Abonnes", icon: "people" },
  { key: "affiliates", label: "Affilies", icon: "cash" },
  { key: "ambassadors", label: "Ambassadeurs", icon: "ribbon" },
  { key: "social", label: "Reseaux", icon: "share-social" },
  { key: "campaigns", label: "Campagnes", icon: "megaphone" },
  { key: "messages", label: "Messages", icon: "chatbubbles" },
];

const SOCIAL_FIELDS = ["Facebook", "Instagram", "WhatsApp", "YouTube"] as const;

const EMPTY_SLIDER_DRAFT = {
  photo: "",
  heading: "",
  content: "",
  button_text: "",
  button_url: "",
  position: "Center" as "Left" | "Center" | "Right",
  h1_color: "#FFFFFF",
  p_color: "#FFFFFF",
  h3_color: "#FFFFFF",
  button_color: "#7C3AED",
};

const SOCIAL_META: Record<string, { icon: keyof typeof Ionicons.glyphMap; color: string }> = {
  facebook: { icon: "logo-facebook", color: "#1877F2" },
  instagram: { icon: "logo-instagram", color: "#E1306C" },
  tiktok: { icon: "logo-tiktok", color: "#0F172A" },
  whatsapp: { icon: "logo-whatsapp", color: "#25D366" },
  x: { icon: "logo-twitter", color: "#0F172A" },
  twitter: { icon: "logo-twitter", color: "#0F172A" },
  youtube: { icon: "logo-youtube", color: "#FF0000" },
  linkedin: { icon: "logo-linkedin", color: "#0A66C2" },
};

export default function MarketingScreen({ onOpenConversation }: { onOpenConversation?: (target: ConversationLaunchTarget) => void } = {}) {
  const { mode } = useTheme();
  const { sessionId } = useAuth();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [tab, setTab] = useState<Tab>("followers");
  const [search, setSearch] = useState("");
  const { data, loading, refreshing, error, fromCache, boutiqueId, refresh } = useVendorAdminSection("marketing", 8000);
  const [marketingState, setMarketingState] = useState<VendorMarketingData | null>(null);
  const marketing = marketingState ?? data?.marketing;

  const [socialEditorOpen, setSocialEditorOpen] = useState(false);
  const [socialDraft, setSocialDraft] = useState<Array<{ name: string; url: string }>>([]);
  const [savingSocials, setSavingSocials] = useState(false);
  const [sliderEditor, setSliderEditor] = useState<MarketingSlider | null>(null);
  const [sliderDraft, setSliderDraft] = useState(EMPTY_SLIDER_DRAFT);
  const [savingAction, setSavingAction] = useState(false);
  const [actionError, setActionError] = useState<string | null>(null);
  const [affiliates, setAffiliates] = useState<VendorAffiliate[]>([]);
  const [affiliateStats, setAffiliateStats] = useState<Record<string, number | string>>({});
  const [affiliateProducts, setAffiliateProducts] = useState<VendorAffiliateProduct[]>([]);
  const [affiliatesLoading, setAffiliatesLoading] = useState(false);

  useEffect(() => {
    setMarketingState(data?.marketing ?? null);
  }, [data?.marketing]);

  useEffect(() => {
    if (!sessionId) return;
    let cancelled = false;
    fetchVendorMarketing({ sessionId, boutiqueId }).then((res) => {
      if (!cancelled && res.ok && res.data?.success && res.data.marketing) setMarketingState(res.data.marketing);
    });
    return () => {
      cancelled = true;
    };
  }, [boutiqueId, sessionId]);

  const loadAffiliates = React.useCallback(async () => {
    if (!sessionId) return;
    setAffiliatesLoading(true);
    const res = await fetchAffiliateWallet({ sessionId, timeoutMs: 9000 });
    setAffiliatesLoading(false);
    if (res.ok && res.data?.success) {
      setAffiliates(res.data.vendor?.affiliates ?? []);
      setAffiliateStats(res.data.vendor?.stats ?? {});
      setAffiliateProducts(res.data.vendor?.products ?? []);
    } else {
      setActionError(res.ok ? res.data?.error || "Affiliés non chargés." : res.error);
    }
  }, [sessionId]);

  useEffect(() => {
    if (!sessionId) return;
    let active = true;
    let socket: ReturnType<typeof getLiveSocket> = null;
    const syncAffiliates = () => { if (active) void loadAffiliates(); };
    void fetchCommerceRealtimeToken({ sessionId, timeoutMs: 7000 }).then((res) => {
      if (!active || !res.ok || !res.data?.success || !res.data.token) return;
      socket = getLiveSocket(sessionId);
      socket?.emit("commerce:subscribe", { token: res.data.token });
      ["affiliate:new_shop_member", "affiliate:status_updated", "affiliate:product_updated", "affiliate:commission_pending"].forEach((event) => socket?.on(event, syncAffiliates));
    });
    return () => {
      active = false;
      ["affiliate:new_shop_member", "affiliate:status_updated", "affiliate:product_updated", "affiliate:commission_pending"].forEach((event) => socket?.off(event, syncAffiliates));
    };
  }, [loadAffiliates, sessionId]);

  useEffect(() => {
    if (tab === "affiliates" || tab === "ambassadors") void loadAffiliates();
  }, [loadAffiliates, tab]);

  const changeAffiliate = async (affiliate: VendorAffiliate, role: "affiliate" | "ambassador", status = "active") => {
    if (!sessionId) return;
    setSavingAction(true);
    setActionError(null);
    const res = await updateVendorAffiliate({
      boutique_id: boutiqueId || undefined,
      affiliate_cust_id: affiliate.affiliate_cust_id,
      role,
      status,
      commission_rate: role === "ambassador" ? Math.max(10, Number(affiliate.commission_rate || 0)) : Number(affiliate.commission_rate || 5),
    }, { sessionId, timeoutMs: 9000 });
    setSavingAction(false);
    if (!res.ok || !res.data?.success) {
      setActionError(res.ok ? res.data?.error || "Mise à jour impossible." : res.error);
      return;
    }
    setAffiliates(res.data.vendor?.affiliates ?? []);
    setAffiliateStats(res.data.vendor?.stats ?? {});
    setAffiliateProducts(res.data.vendor?.products ?? affiliateProducts);
  };

  const saveProductAffiliate = async (product: VendorAffiliateProduct, changes: Partial<VendorAffiliateProduct>) => {
    if (!sessionId) return;
    const next = { ...product, ...changes };
    setSavingAction(true);
    setActionError(null);
    const res = await updateVendorProductAffiliate({
      boutique_id: boutiqueId || undefined,
      product_id: next.product_id,
      active: Number(next.affiliate_enabled) === 1 || next.affiliate_enabled === true,
      commission_type: next.commission_type,
      standard_commission: Number(next.standard_commission || 0),
      ambassador_commission: Number(next.ambassador_commission || 0),
      allow_affiliate_coupons: Number(next.allow_affiliate_coupons) === 1 || next.allow_affiliate_coupons === true,
      allow_ambassador_coupons: Number(next.allow_ambassador_coupons) === 1 || next.allow_ambassador_coupons === true,
    }, { sessionId, timeoutMs: 9000 });
    setSavingAction(false);
    if (!res.ok || !res.data?.success) {
      setActionError(res.ok ? res.data?.error || "Configuration produit non sauvegardee." : res.error);
      return;
    }
    setAffiliates(res.data.vendor?.affiliates ?? affiliates);
    setAffiliateStats(res.data.vendor?.stats ?? affiliateStats);
    setAffiliateProducts(res.data.vendor?.products ?? affiliateProducts.map((item) => item.product_id === next.product_id ? next : item));
  };

  const openSocialEditor = () => {
    const socials = marketing?.socials ?? [];
    setSocialDraft(SOCIAL_FIELDS.map((name) => {
      const found = socials.find((s) => socialKey(s.name) === socialKey(name));
      return { name, url: found?.url || "" };
    }));
    setSocialEditorOpen(true);
  };

  const submitSocials = async () => {
    if (!sessionId) return;
    setSavingSocials(true);
    try {
      const res = await saveVendorSocials(socialDraft, { sessionId, boutiqueId });
      if (res.ok && res.data?.success) {
        if (res.data.marketing) setMarketingState(res.data.marketing);
        setSocialEditorOpen(false);
        await refresh();
      } else {
        setActionError(res.ok ? (res.data?.error ?? "Reseaux non sauvegardes.") : res.error);
      }
    } finally {
      setSavingSocials(false);
    }
  };

  const removeFollower = (follower: MarketingFollower) => {
    if (!sessionId) return;
    const run = async () => {
      setSavingAction(true);
      setActionError(null);
      try {
        const res = await deleteVendorFollower(follower.id, { sessionId, boutiqueId });
        if (!res.ok || !res.data?.success) {
          setActionError(res.ok ? (res.data?.error ?? "Suppression impossible.") : res.error);
          return;
        }
        if (res.data.marketing) setMarketingState(res.data.marketing);
        await refresh();
      } finally {
        setSavingAction(false);
      }
    };
    if (typeof Alert?.alert === "function") {
      Alert.alert("Retirer l'abonne", `Supprimer ${follower.name || "cet abonne"} des abonnes ?`, [
        { text: "Annuler", style: "cancel" },
        { text: "Supprimer", style: "destructive", onPress: run },
      ]);
    } else {
      void run();
    }
  };

  const openMessage = (follower: MarketingFollower) => {
    setActionError(null);
    onOpenConversation?.({
      boutiqueId: boutiqueId || undefined,
      peerId: follower.id,
      perspective: "vendor",
      name: follower.name || "Client",
      avatarUri: follower.avatar_url || undefined,
    });
  };

  const openSliderEditor = (slider?: MarketingSlider) => {
    setActionError(null);
    setSliderEditor(slider ?? ({ id: 0 } as MarketingSlider));
    setSliderDraft(slider ? {
      photo: slider.photo || slider.photo_url || "",
      heading: slider.heading || "",
      content: slider.content || "",
      button_text: slider.button_text || "",
      button_url: slider.button_url || "",
      position: slider.position === "Left" || slider.position === "Right" ? slider.position : "Center",
      h1_color: slider.h1_color || "#FFFFFF",
      p_color: slider.p_color || "#FFFFFF",
      h3_color: slider.h3_color || "#FFFFFF",
      button_color: slider.button_color || "#7C3AED",
    } : EMPTY_SLIDER_DRAFT);
  };

  const pickSliderImage = async () => {
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      setActionError("Autorisez l'acces aux photos pour ajouter une banniere.");
      return;
    }
    const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: "images", quality: 0.9 });
    if (result.canceled || !result.assets[0]) return;
    setSliderDraft((current) => ({ ...current, photo: result.assets[0].uri }));
  };

  const submitSlider = async () => {
    if (!sessionId) return;
    setSavingAction(true);
    setActionError(null);
    try {
      let photo = sliderDraft.photo;
      if (photo && !/^https?:\/\//i.test(photo) && !/^[\w.-]+\.(jpe?g|png|webp)$/i.test(photo)) {
        const formData = new FormData();
        formData.append("boutique_id", String(boutiqueId || 0));
        formData.append("target", "slider");
        formData.append("file", { uri: photo, name: `banniere-${Date.now()}.jpg`, type: "image/jpeg" } as any);
        const upload = await apiPostMultipart<{ success?: boolean; error?: string; file?: string }>(
          "/nouru_/app/api_php/api_vendor_branding.php",
          formData,
          { sessionId, timeoutMs: 20000 }
        );
        if (!upload.ok || !upload.data?.success || !upload.data.file) {
          setActionError(upload.ok ? upload.data?.error || "Image non enregistree." : upload.error);
          return;
        }
        photo = upload.data.file;
      }
      const res = await saveVendorSlider(
        {
          slider_id: sliderEditor?.id || undefined,
          ...sliderDraft,
          photo,
        },
        { sessionId, boutiqueId }
      );
      if (!res.ok || !res.data?.success) {
        setActionError(res.ok ? (res.data?.error ?? "Banniere non sauvegardee.") : res.error);
        return;
      }
      if (res.data.marketing) setMarketingState(res.data.marketing);
      setSliderEditor(null);
      await refresh();
    } finally {
      setSavingAction(false);
    }
  };

  const removeSlider = (slider: MarketingSlider) => {
    if (!sessionId) return;
    const run = async () => {
      setSavingAction(true);
      setActionError(null);
      try {
        const res = await deleteVendorSlider(slider.id, { sessionId, boutiqueId });
        if (!res.ok || !res.data?.success) {
          setActionError(res.ok ? (res.data?.error ?? "Suppression impossible.") : res.error);
          return;
        }
        if (res.data.marketing) setMarketingState(res.data.marketing);
        await refresh();
      } finally {
        setSavingAction(false);
      }
    };
    if (typeof Alert?.alert === "function") {
      Alert.alert("Supprimer la banniere", `Supprimer ${slider.heading || "cette banniere"} ?`, [
        { text: "Annuler", style: "cancel" },
        { text: "Supprimer", style: "destructive", onPress: run },
      ]);
    } else {
      void run();
    }
  };

  return (
    <View style={styles.wrap}>
      <View style={styles.tabBar}>
        {TABS.map((item) => (
          <TabBtn key={item.key} active={tab === item.key} icon={item.icon} label={item.label} onPress={() => setTab(item.key)} />
        ))}
      </View>

      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor="#A855F7" />}
      >
        <Header styles={styles} stats={marketing?.stats} loading={loading} fromCache={fromCache} error={error} />
        {actionError ? <Text style={styles.errorText}>{actionError}</Text> : null}

        {tab !== "messages" ? <View style={styles.searchBox}>
          <Ionicons name="search" size={13} color={styles._muted} />
          <TextInput value={search} onChangeText={setSearch} placeholder="Rechercher abonnes, reseaux, campagnes..." placeholderTextColor={styles._muted} style={styles.searchInput} />
        </View> : null}

        {loading && !marketing ? <Skeleton styles={styles} label="Chargement marketing..." /> : null}
        {tab === "followers" && marketing ? <FollowersView styles={styles} search={search} followers={marketing.followers} onMessage={openMessage} onDelete={removeFollower} /> : null}
        {tab === "affiliates" ? (
          <>
            <AmbassadorsView styles={styles} search={search} affiliates={affiliates.filter((item) => item.role !== "ambassador")} stats={affiliateStats} loading={affiliatesLoading} busy={savingAction} onChange={changeAffiliate} mode="affiliates" />
            <ProductAffiliateSettings styles={styles} products={affiliateProducts} busy={savingAction} onSave={saveProductAffiliate} />
          </>
        ) : null}
        {tab === "ambassadors" ? <AmbassadorsView styles={styles} search={search} affiliates={affiliates.filter((item) => item.role === "ambassador")} stats={affiliateStats} loading={affiliatesLoading} busy={savingAction} onChange={changeAffiliate} mode="ambassadors" /> : null}
        {tab === "social" && marketing ? <SocialView styles={styles} search={search} socials={marketing.socials} onEdit={openSocialEditor} /> : null}
        {tab === "campaigns" && marketing ? <CampaignsView styles={styles} search={search} sliders={marketing.sliders ?? []} onCreate={() => openSliderEditor()} onEdit={openSliderEditor} onDelete={removeSlider} /> : null}
        {tab === "messages" ? <MarketingMessagesView styles={styles} boutiqueId={boutiqueId} sessionId={sessionId} followerCount={marketing?.followers.length ?? 0} /> : null}
        {!marketing && !loading ? <Empty styles={styles} label={error ? `Marketing non charge: ${error}` : "Marketing non charge pour cette boutique."} /> : null}
      </ScrollView>

      <Modal visible={socialEditorOpen} animationType="slide" onRequestClose={() => setSocialEditorOpen(false)}>
        <View style={styles.modalRoot}>
          <View style={styles.modalTop}>
            <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setSocialEditorOpen(false)}>
              <Ionicons name="close" size={18} color={styles._text} />
            </Pressable>
            <Text style={styles.modalTitle}>Reseaux sociaux</Text>
            <View style={{ width: 36 }} />
          </View>
          <ScrollView contentContainerStyle={styles.modalBody}>
            <Text style={styles.modalHint}>Ajoutez les liens des reseaux sociaux. Laissez vide pour ne pas afficher.</Text>
            {socialDraft.map((item, index) => {
              const meta = socialMeta(item.name);
              return (
                <View key={`${item.name}-${index}`} style={styles.editSocialRow}>
                  <View style={[styles.socialIcon, { backgroundColor: `${meta.color}22` }]}>
                    <Ionicons name={meta.icon} size={17} color={meta.color} />
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.fieldLabel}>{item.name}</Text>
                    <TextInput
                      value={item.url}
                      onChangeText={(url) => setSocialDraft((prev) => prev.map((row, i) => i === index ? { ...row, url } : row))}
                      placeholder="https://..."
                      placeholderTextColor={styles._muted}
                      style={styles.fieldInput}
                    />
                  </View>
                </View>
              );
            })}
            {actionError ? <Text style={styles.errorText}>{actionError}</Text> : null}
            <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={submitSocials} disabled={savingSocials}>
              {savingSocials ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="save" size={14} color="#FFFFFF" />}
              <Text style={styles.primaryBtnText}>Synchroniser</Text>
            </Pressable>
          </ScrollView>
        </View>
      </Modal>

      <Modal visible={!!sliderEditor} animationType="slide" onRequestClose={() => setSliderEditor(null)}>
        <View style={styles.modalRoot}>
          <View style={styles.modalTop}>
            <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setSliderEditor(null)}>
              <Ionicons name="close" size={18} color={styles._text} />
            </Pressable>
            <Text style={styles.modalTitle}>{sliderEditor?.id ? "Modifier banniere" : "Nouvelle banniere"}</Text>
            <View style={{ width: 36 }} />
          </View>
          <ScrollView contentContainerStyle={styles.modalBody}>
            <View style={styles.formHeaderCard}>
              <Text style={styles.formHeaderTitle}>Campagne banniere</Text>
              <Text style={styles.subText}>Photo, titre, contenu, bouton et position comme dans slider.php.</Text>
            </View>
            <Pressable accessibilityRole="button" onPress={pickSliderImage} style={styles.bannerPicker}>
              {sliderDraft.photo ? <Image source={{ uri: sliderDraft.photo }} style={styles.bannerPickerImage} /> : <Ionicons name="image-outline" size={28} color={styles._muted} />}
              <View style={styles.bannerPickerOverlay}>
                <Ionicons name="camera-outline" size={15} color="#FFFFFF" />
                <Text style={styles.bannerPickerText}>{sliderDraft.photo ? "Remplacer l'image" : "Choisir l'image"}</Text>
              </View>
            </Pressable>
            <Field styles={styles} label="Titre" value={sliderDraft.heading} onChangeText={(heading) => setSliderDraft((p) => ({ ...p, heading }))} />
            <Field styles={styles} label="Contenu" value={sliderDraft.content} multiline onChangeText={(content) => setSliderDraft((p) => ({ ...p, content }))} />
            <View style={styles.twoCol}>
              <Field styles={styles} label="Texte du bouton" value={sliderDraft.button_text} onChangeText={(button_text) => setSliderDraft((p) => ({ ...p, button_text }))} />
              <Field styles={styles} label="URL du bouton" value={sliderDraft.button_url} onChangeText={(button_url) => setSliderDraft((p) => ({ ...p, button_url }))} />
            </View>
            <Text style={styles.fieldLabel}>Position</Text>
            <View style={styles.choiceRow}>
              {(["Left", "Center", "Right"] as const).map((position) => (
                <Pressable key={position} accessibilityRole="button" style={[styles.choiceChip, sliderDraft.position === position && styles.choiceChipActive]} onPress={() => setSliderDraft((p) => ({ ...p, position }))}>
                  <Text style={[styles.choiceText, sliderDraft.position === position && { color: "#FFFFFF" }]}>{position === "Left" ? "Gauche" : position === "Right" ? "Droite" : "Centre"}</Text>
                </Pressable>
              ))}
            </View>
            {actionError ? <Text style={styles.errorText}>{actionError}</Text> : null}
            <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={submitSlider} disabled={savingAction}>
              {savingAction ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="save" size={14} color="#FFFFFF" />}
              <Text style={styles.primaryBtnText}>Enregistrer</Text>
            </Pressable>
          </ScrollView>
        </View>
      </Modal>
    </View>
  );
}

function Header({ styles, stats, loading, fromCache, error }: { styles: ReturnType<typeof makeStyles>; stats?: any; loading: boolean; fromCache: boolean; error: string | null }) {
  return (
    <LinearGradient colors={["#111827", "#7C3AED", "#EC4899"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
      <View style={styles.heroBadge}><Ionicons name="megaphone" size={16} color="#FACC15" /></View>
      <Text style={styles.heroEyebrow}>MARKETING BOUTIQUE</Text>
      <Text style={styles.heroTitle}>{loading ? "Synchronisation..." : `${stats?.followers ?? 0} abonnes · ${stats?.linked_socials ?? 0} reseaux lies`}</Text>
      <View style={styles.heroStats}>
        <Stat value={String(stats?.followers ?? 0)} label="Abonnes" />
        <Stat value={String(stats?.active_followers ?? 0)} label="Actifs" />
        <Stat value={String(stats?.linked_socials ?? 0)} label="Reseaux" />
        <Stat value={String(stats?.sliders ?? 0)} label="Bannieres" />
      </View>
      {fromCache || error ? <Text style={styles.syncNote}>{error ? `Mode cache: ${error}` : "Cache local actif · synchro auto"}</Text> : null}
    </LinearGradient>
  );
}

function AmbassadorsView({
  styles,
  affiliates,
  stats,
  search,
  loading,
  busy,
  onChange,
  mode,
}: {
  styles: ReturnType<typeof makeStyles>;
  affiliates: VendorAffiliate[];
  stats: Record<string, number | string>;
  search: string;
  loading: boolean;
  busy: boolean;
  onChange: (affiliate: VendorAffiliate, role: "affiliate" | "ambassador", status?: string) => void;
  mode: "affiliates" | "ambassadors";
}) {
  const query = search.trim().toLowerCase();
  const visible = affiliates.filter((item) => !query || `${item.name} ${item.email} ${item.affiliate_code}`.toLowerCase().includes(query));
  return (
    <>
      <View style={styles.kpiGrid}>
        <MiniKpi value={String(stats.affiliates || affiliates.length)} label="Affiliés" tint="#A855F7" />
        <MiniKpi value={String(stats.sales || 0)} label="Ventes" tint="#22C55E" />
        <MiniKpi value={formatMoney(stats.generated_revenue)} label="Revenus" tint="#06B6D4" />
      </View>
      <View style={styles.card}>
        <View style={styles.row}>
          <Ionicons name="ribbon-outline" size={15} color="#A855F7" />
          <View style={{ flex: 1 }}>
            <Text style={styles.cardTitle}>{mode === "ambassadors" ? "Ambassadeurs officiels" : "Affiliés de la boutique"}</Text>
            <Text style={styles.subText}>{mode === "ambassadors" ? "Gérez les commissions et avantages des ambassadeurs choisis par la boutique." : "Ces clients ont partagé au moins un produit de votre boutique. Vous gardez le contrôle de leur statut."}</Text>
          </View>
          {loading ? <ActivityIndicator color="#A855F7" /> : null}
        </View>
      </View>
      {visible.map((affiliate) => {
        const ambassador = affiliate.role === "ambassador";
        const suspended = affiliate.status === "suspended";
        const avatar = resolvePhotoUri(affiliate.photo, "");
        return (
          <View key={`${affiliate.membership_id}-${affiliate.affiliate_cust_id}`} style={styles.followerRow}>
            {avatar ? <Image source={{ uri: avatar }} style={styles.avatar} /> : <View style={[styles.avatar, styles.avatarFallback]}><Text style={styles.avatarText}>{(affiliate.name || "A").charAt(0)}</Text></View>}
            <View style={{ flex: 1, gap: 3 }}>
              <View style={styles.row}>
                <Text style={styles.fName} numberOfLines={1}>{affiliate.name || "Affilié NOURU"}</Text>
                {ambassador ? <View style={styles.tierChip}><Text style={styles.tierText}>Ambassadeur</Text></View> : null}
              </View>
              <Text style={styles.fMeta}>{affiliate.affiliate_code || "Code en attente"} · {Number(affiliate.commission_rate || 0).toFixed(1)}%</Text>
              <Text style={styles.fMeta}>{affiliate.products_promoted || 0} produits · {affiliate.clicks || 0} clics · {affiliate.sales || 0} ventes</Text>
              <Text style={styles.fMeta}>{formatMoney(affiliate.generated_revenue)} générés · depuis {affiliate.created_at ? formatDate(affiliate.created_at) : "--"}</Text>
            </View>
            <View style={styles.followerActions}>
              <Pressable disabled={busy} onPress={() => onChange(affiliate, ambassador ? "affiliate" : "ambassador", "active")} style={styles.actionPill}>
                <Ionicons name={ambassador ? "arrow-down-outline" : "star-outline"} size={12} color="#A855F7" />
                <Text style={styles.actionPillText}>{ambassador ? "Retirer statut" : "Nommer ambassadeur"}</Text>
              </Pressable>
              <Pressable disabled={busy} onPress={() => onChange(affiliate, affiliate.role, suspended ? "active" : "suspended")} style={[styles.actionPill, suspended && styles.dangerPill]}>
                <Text style={styles.actionPillText}>{suspended ? "Réactiver" : "Suspendre"}</Text>
              </Pressable>
            </View>
          </View>
        );
      })}
      {!loading && visible.length === 0 ? <Empty styles={styles} label={mode === "ambassadors" ? "Aucun ambassadeur officiel pour le moment." : "Aucun client n'a encore partagé un produit affiliable de cette boutique."} /> : null}
    </>
  );
}

function ProductAffiliateSettings({
  styles,
  products,
  busy,
  onSave,
}: {
  styles: ReturnType<typeof makeStyles>;
  products: VendorAffiliateProduct[];
  busy: boolean;
  onSave: (product: VendorAffiliateProduct, changes: Partial<VendorAffiliateProduct>) => void;
}) {
  return (
    <View style={styles.card}>
      <View style={styles.row}>
        <Ionicons name="pricetags-outline" size={16} color="#A855F7" />
        <View style={{ flex: 1 }}>
          <Text style={styles.cardTitle}>Produits commissionnés</Text>
          <Text style={styles.subText}>Activez uniquement les produits que vos affiliés peuvent promouvoir.</Text>
        </View>
      </View>
      {products.map((product) => (
        <AffiliateProductRow key={product.product_id} styles={styles} product={product} busy={busy} onSave={onSave} />
      ))}
      {products.length === 0 ? <Empty styles={styles} label="Aucun produit publié dans cette boutique." /> : null}
    </View>
  );
}

function AffiliateProductRow({
  styles,
  product,
  busy,
  onSave,
}: {
  styles: ReturnType<typeof makeStyles>;
  product: VendorAffiliateProduct;
  busy: boolean;
  onSave: (product: VendorAffiliateProduct, changes: Partial<VendorAffiliateProduct>) => void;
}) {
  const [type, setType] = useState<"percent" | "fixed">(product.commission_type || "percent");
  const [standard, setStandard] = useState(String(product.standard_commission ?? 5));
  const [ambassador, setAmbassador] = useState(String(product.ambassador_commission ?? 10));
  const enabled = Number(product.affiliate_enabled) === 1 || product.affiliate_enabled === true;

  useEffect(() => {
    setType(product.commission_type || "percent");
    setStandard(String(product.standard_commission ?? 5));
    setAmbassador(String(product.ambassador_commission ?? 10));
  }, [product.product_id, product.commission_type, product.standard_commission, product.ambassador_commission]);

  return (
    <View style={styles.productAffiliateRow}>
      <View style={styles.row}>
        <View style={styles.productAffiliateIcon}><Ionicons name="cube-outline" size={15} color="#A855F7" /></View>
        <View style={{ flex: 1 }}>
          <Text style={styles.fName} numberOfLines={1}>{product.name}</Text>
          <Text style={styles.fMeta}>{formatMoney(product.price)}</Text>
        </View>
        <Pressable disabled={busy} onPress={() => onSave(product, { affiliate_enabled: enabled ? 0 : 1 })} style={[styles.choiceChip, enabled && styles.choiceChipActive]}>
          <Text style={[styles.choiceText, enabled && { color: "#FFFFFF" }]}>{enabled ? "Activé" : "Inactif"}</Text>
        </Pressable>
      </View>
      {enabled ? (
        <>
          <View style={styles.choiceRow}>
            <Pressable onPress={() => setType("percent")} style={[styles.choiceChip, type === "percent" && styles.choiceChipActive]}><Text style={[styles.choiceText, type === "percent" && { color: "#FFFFFF" }]}>Pourcentage</Text></Pressable>
            <Pressable onPress={() => setType("fixed")} style={[styles.choiceChip, type === "fixed" && styles.choiceChipActive]}><Text style={[styles.choiceText, type === "fixed" && { color: "#FFFFFF" }]}>Montant fixe</Text></Pressable>
          </View>
          <View style={styles.commissionFields}>
            <TextInput value={standard} onChangeText={setStandard} keyboardType="decimal-pad" placeholder="Affilié" placeholderTextColor={styles._muted} style={[styles.fieldInput, { flex: 1 }]} />
            <TextInput value={ambassador} onChangeText={setAmbassador} keyboardType="decimal-pad" placeholder="Ambassadeur" placeholderTextColor={styles._muted} style={[styles.fieldInput, { flex: 1 }]} />
            <Text style={styles.commissionUnit}>{type === "percent" ? "%" : "FC"}</Text>
          </View>
          <View style={styles.choiceRow}>
            <Pressable
              disabled={busy}
              onPress={() => onSave(product, { allow_affiliate_coupons: Number(product.allow_affiliate_coupons) === 1 ? 0 : 1 })}
              style={[styles.choiceChip, (Number(product.allow_affiliate_coupons) === 1 || product.allow_affiliate_coupons === true) && styles.choiceChipActive]}
            >
              <Text style={[styles.choiceText, (Number(product.allow_affiliate_coupons) === 1 || product.allow_affiliate_coupons === true) && { color: "#FFFFFF" }]}>Coupons affiliés</Text>
            </Pressable>
            <Pressable
              disabled={busy}
              onPress={() => onSave(product, { allow_ambassador_coupons: Number(product.allow_ambassador_coupons) === 1 ? 0 : 1 })}
              style={[styles.choiceChip, (Number(product.allow_ambassador_coupons) === 1 || product.allow_ambassador_coupons === true) && styles.choiceChipActive]}
            >
              <Text style={[styles.choiceText, (Number(product.allow_ambassador_coupons) === 1 || product.allow_ambassador_coupons === true) && { color: "#FFFFFF" }]}>Coupons ambassadeurs</Text>
            </Pressable>
          </View>
          <Pressable disabled={busy} onPress={() => onSave(product, { commission_type: type, standard_commission: Number(standard.replace(",", ".")) || 0, ambassador_commission: Number(ambassador.replace(",", ".")) || 0 })} style={styles.smallBtn}>
            <Ionicons name="save-outline" size={12} color="#A855F7" />
            <Text style={styles.smallBtnText}>Enregistrer</Text>
          </Pressable>
        </>
      ) : null}
    </View>
  );
}

function formatMoney(value: unknown) {
  return `${Number(value || 0).toLocaleString("fr-FR", { maximumFractionDigits: 0 })} FC`;
}

function FollowersView({
  styles,
  followers,
  search,
  onMessage,
  onDelete,
}: {
  styles: ReturnType<typeof makeStyles>;
  followers: MarketingFollower[];
  search: string;
  onMessage: (follower: MarketingFollower) => void;
  onDelete: (follower: MarketingFollower) => void;
}) {
  const q = search.trim().toLowerCase();
  const visible = followers.filter((f) => !q || `${f.name} ${f.email} ${f.segment}`.toLowerCase().includes(q));
  return (
    <>
      <View style={styles.kpiGrid}>
        <MiniKpi tint="#22C55E" value={String(followers.length)} label="Total" />
        <MiniKpi tint="#06B6D4" value={String(visible.length)} label="Filtres" />
        <MiniKpi tint="#F59E0B" value="Live" label="Sync" />
      </View>
      {visible.map((f) => (
        <View key={`${f.id}-${f.since}`} style={styles.followerRow}>
          {f.avatar_url ? (
            <Image source={{ uri: f.avatar_url }} style={styles.avatar} />
          ) : (
            <View style={[styles.avatar, styles.avatarFallback]}><Text style={styles.avatarText}>{String(f.name || "?").charAt(0)}</Text></View>
          )}
          <View style={{ flex: 1 }}>
            <View style={styles.row}>
              <Text style={styles.fName} numberOfLines={1}>{f.name}</Text>
              <View style={styles.tierChip}><Text style={styles.tierText}>{f.segment || "Abonne"}</Text></View>
            </View>
            <Text style={styles.fMeta} numberOfLines={1}>{f.email || "Client mobile"} · {formatDate(f.since)}</Text>
          </View>
          <View style={styles.followerActions}>
            <Pressable accessibilityRole="button" style={styles.actionPill} onPress={() => onMessage(f)}>
              <Ionicons name="chatbubble-outline" size={12} color="#A855F7" />
              <Text style={styles.actionPillText}>Message</Text>
            </Pressable>
            <Pressable accessibilityRole="button" style={[styles.actionPill, styles.dangerPill]} onPress={() => onDelete(f)}>
              <Ionicons name="trash-outline" size={12} color="#EF4444" />
            </Pressable>
          </View>
        </View>
      ))}
      {visible.length === 0 ? <Empty styles={styles} label="Aucun abonne trouve." /> : null}
    </>
  );
}

function SocialView({ styles, socials, search, onEdit }: { styles: ReturnType<typeof makeStyles>; socials: MarketingSocial[]; search: string; onEdit: () => void }) {
  const q = search.trim().toLowerCase();
  const visible = socials.filter((s) => !q || `${s.name} ${s.url}`.toLowerCase().includes(q));
  return (
    <>
      <View style={styles.row}>
        <Text style={[styles.sectionLabel, { flex: 1 }]}>PLATEFORMES</Text>
        <Pressable accessibilityRole="button" style={styles.smallBtn} onPress={onEdit}>
          <Ionicons name="create-outline" size={12} color="#A855F7" />
          <Text style={styles.smallBtnText}>Modifier</Text>
        </Pressable>
      </View>
      {visible.map((s) => {
        const meta = socialMeta(s.name);
        return (
          <View key={s.name} style={styles.socialCard}>
            <View style={[styles.socialIcon, { backgroundColor: `${meta.color}22` }]}>
              <Ionicons name={meta.icon} size={18} color={meta.color} />
            </View>
            <View style={{ flex: 1 }}>
              <View style={styles.row}>
                <Text style={styles.socialName}>{s.name}</Text>
                <View style={[styles.statusPill, { backgroundColor: s.active ? "rgba(34,197,94,0.14)" : "rgba(245,158,11,0.14)" }]}>
                  <Text style={[styles.statusText, { color: s.active ? "#22C55E" : "#F59E0B" }]}>{s.active ? "LIE" : "A LIER"}</Text>
                </View>
              </View>
              <Text style={styles.socialHandle} numberOfLines={1}>{s.url || "Aucun lien configure"}</Text>
              <Text style={styles.socialMetric}>{s.clicks || 0} clics suivis</Text>
            </View>
          </View>
        );
      })}
      {visible.length === 0 ? <Empty styles={styles} label="Aucun reseau affiche. Ajoutez un lien pour l'activer." /> : null}
    </>
  );
}

function CampaignsView({
  styles,
  sliders,
  search,
  onCreate,
  onEdit,
  onDelete,
}: {
  styles: ReturnType<typeof makeStyles>;
  sliders: MarketingSlider[];
  search: string;
  onCreate: () => void;
  onEdit: (slider: MarketingSlider) => void;
  onDelete: (slider: MarketingSlider) => void;
}) {
  const q = search.trim().toLowerCase();
  const visible = sliders.filter((s) => !q || `${s.heading} ${s.content} ${s.button_text}`.toLowerCase().includes(q));
  return (
    <>
      <View style={styles.row}>
        <Text style={[styles.sectionLabel, { flex: 1 }]}>BANNIERES CAMPAGNES</Text>
        <Pressable accessibilityRole="button" style={styles.smallBtn} onPress={onCreate}>
          <Ionicons name="add" size={12} color="#A855F7" />
          <Text style={styles.smallBtnText}>Ajouter</Text>
        </Pressable>
      </View>
      {visible.map((slider) => (
        <View key={slider.id} style={styles.sliderCard}>
          {slider.photo_url ? <Image source={{ uri: slider.photo_url }} style={styles.sliderImage} /> : <View style={styles.sliderImageFallback}><Ionicons name="image-outline" size={24} color={styles._muted} /></View>}
          <View style={{ flex: 1, gap: 4 }}>
            <Text style={styles.cardTitle} numberOfLines={1}>{slider.heading || "Banniere sans titre"}</Text>
            <Text style={styles.subText} numberOfLines={2}>{slider.content || "Aucun contenu"}</Text>
            <Text style={styles.socialMetric} numberOfLines={1}>{slider.button_text || "Sans bouton"} - {slider.position || "Center"}</Text>
          </View>
          <View style={styles.row}>
            <Pressable accessibilityRole="button" style={styles.iconAction} onPress={() => onEdit(slider)}><Ionicons name="create-outline" size={13} color="#A855F7" /></Pressable>
            <Pressable accessibilityRole="button" style={[styles.iconAction, styles.dangerPill]} onPress={() => onDelete(slider)}><Ionicons name="trash-outline" size={13} color="#EF4444" /></Pressable>
          </View>
        </View>
      ))}
      {visible.length === 0 ? <Empty styles={styles} label="Aucune banniere trouvee." /> : null}
    </>
  );
}

function MarketingMessagesView({
  styles,
  boutiqueId,
  sessionId,
  followerCount,
}: {
  styles: ReturnType<typeof makeStyles>;
  boutiqueId?: number | null;
  sessionId?: string | null;
  followerCount: number;
}) {
  const [autoReplyEnabled, setAutoReplyEnabled] = useState(false);
  const [autoReplyMessage, setAutoReplyMessage] = useState("");
  const [audience, setAudience] = useState<MarketingAudience>("followers");
  const [campaignMessage, setCampaignMessage] = useState("");
  const [busy, setBusy] = useState(false);
  const [status, setStatus] = useState<{ tone: "success" | "error"; text: string } | null>(null);

  useEffect(() => {
    if (!sessionId) return;
    let cancelled = false;
    const autoReplyPath = boutiqueId
      ? `${endpoints.dashboard.vendorAutoReply.path}?boutique_id=${boutiqueId}`
      : endpoints.dashboard.vendorAutoReply.path;
    void apiGetJson<{ success?: boolean; enabled?: boolean | number; message?: string }>(
      autoReplyPath,
      { sessionId, timeoutMs: 8000 }
    ).then((res) => {
      if (cancelled || !res.ok || res.data?.success === false) return;
      setAutoReplyEnabled(res.data.enabled === true || Number(res.data.enabled) === 1);
      setAutoReplyMessage(String(res.data.message || ""));
    });
    return () => { cancelled = true; };
  }, [boutiqueId, sessionId]);

  const saveAutoReply = async () => {
    if (!sessionId) return;
    setBusy(true);
    setStatus(null);
    try {
      const autoReplyPath = boutiqueId
        ? `${endpoints.dashboard.vendorAutoReply.path}?boutique_id=${boutiqueId}`
        : endpoints.dashboard.vendorAutoReply.path;
      const res = await apiPostJson<{ success?: boolean; error?: string }>(
        autoReplyPath,
        { enabled: autoReplyEnabled ? 1 : 0, message: autoReplyMessage.trim() },
        { sessionId, timeoutMs: 10000 }
      );
      setStatus(res.ok && res.data?.success !== false
        ? { tone: "success", text: "Reponse automatique enregistree." }
        : { tone: "error", text: (res.ok ? res.data?.error : res.error) || "Enregistrement impossible." });
    } finally {
      setBusy(false);
    }
  };

  const sendCampaign = async () => {
    if (!sessionId || !campaignMessage.trim()) return;
    setBusy(true);
    setStatus(null);
    try {
      const res = await sendVendorAudienceMessage(audience, campaignMessage.trim(), { sessionId, boutiqueId });
      if (res.ok && res.data?.success) {
        setStatus({ tone: "success", text: `${Number(res.data.sent || 0)} message(s) envoye(s) dans les conversations concernees.` });
        setCampaignMessage("");
      } else {
        setStatus({ tone: "error", text: (res.ok ? res.data?.error : res.error) || "Envoi impossible." });
      }
    } finally {
      setBusy(false);
    }
  };

  const audienceOptions: Array<{ key: MarketingAudience; label: string; hint: string }> = [
    { key: "followers", label: "Abonnes", hint: `${followerCount} abonne(s) de la boutique` },
    { key: "birthdays", label: "Anniversaires", hint: "Abonnes dont l'anniversaire est aujourd'hui" },
    { key: "new_users", label: "Nouveaux", hint: "Nouveaux abonnes inscrits depuis moins de 30 jours" },
  ];

  return (
    <>
      <View style={styles.card}>
        <View style={styles.row}>
          <View style={[styles.socialIcon, { backgroundColor: "rgba(168,85,247,0.16)" }]}>
            <Ionicons name="chatbubble-ellipses-outline" size={18} color="#A855F7" />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.cardTitle}>Reponse automatique</Text>
            <Text style={styles.subText}>Envoyee au premier message d'un client, dans la meme conversation.</Text>
          </View>
          <Pressable
            accessibilityRole="button"
            onPress={() => setAutoReplyEnabled((value) => !value)}
            style={[styles.choiceChip, autoReplyEnabled && styles.choiceChipActive]}
          >
            <Text style={[styles.choiceText, autoReplyEnabled && { color: "#FFFFFF" }]}>{autoReplyEnabled ? "Active" : "Inactive"}</Text>
          </Pressable>
        </View>
        <TextInput
          value={autoReplyMessage}
          onChangeText={setAutoReplyMessage}
          placeholder="Bonjour, merci pour votre message. Notre equipe vous repond rapidement."
          placeholderTextColor={styles._muted}
          multiline
          style={[styles.fieldInput, styles.textArea]}
        />
        <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={saveAutoReply} disabled={busy}>
          {busy ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="save-outline" size={14} color="#FFFFFF" />}
          <Text style={styles.primaryBtnText}>Enregistrer la reponse</Text>
        </Pressable>
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Message cible</Text>
        <Text style={styles.subText}>Chaque envoi rejoint la conversation unique entre le client et votre boutique.</Text>
        <View style={styles.choiceRow}>
          {audienceOptions.map((option) => (
            <Pressable
              key={option.key}
              accessibilityRole="button"
              onPress={() => setAudience(option.key)}
              style={[styles.choiceChip, audience === option.key && styles.choiceChipActive]}
            >
              <Text style={[styles.choiceText, audience === option.key && { color: "#FFFFFF" }]}>{option.label}</Text>
            </Pressable>
          ))}
        </View>
        <Text style={styles.subText}>{audienceOptions.find((option) => option.key === audience)?.hint}</Text>
        <TextInput
          value={campaignMessage}
          onChangeText={setCampaignMessage}
          placeholder="Redigez votre message marketing..."
          placeholderTextColor={styles._muted}
          multiline
          style={[styles.fieldInput, styles.textArea]}
        />
        <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={sendCampaign} disabled={busy || !campaignMessage.trim()}>
          {busy ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="send" size={14} color="#FFFFFF" />}
          <Text style={styles.primaryBtnText}>Envoyer au segment</Text>
        </Pressable>
      </View>

      {status ? <Text style={status.tone === "success" ? styles.successText : styles.errorText}>{status.text}</Text> : null}
    </>
  );
}

function TabBtn({ active, icon, label, onPress }: { active: boolean; icon: keyof typeof Ionicons.glyphMap; label: string; onPress: () => void }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={[s.tab, active && s.tabActive]}>
      <Ionicons name={icon} size={12} color={active ? "#FFFFFF" : s._muted} />
      <Text style={[s.tabText, active && { color: "#FFFFFF" }]}>{label}</Text>
    </Pressable>
  );
}

function MiniKpi({ tint, value, label }: { tint: string; value: string; label: string }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  return (
    <View style={[s.miniKpi, { borderColor: `${tint}55` }]}>
      <Text style={[s.miniKpiValue, { color: tint }]}>{value}</Text>
      <Text style={s.miniKpiLabel}>{label}</Text>
    </View>
  );
}

function Stat({ value, label }: { value: string; label: string }) {
  return (
    <View style={{ alignItems: "center", flex: 1 }}>
      <Text style={{ color: "#FFFFFF", fontSize: 13, fontWeight: "900" }}>{value}</Text>
      <Text style={{ color: "rgba(255,255,255,0.78)", fontSize: 8.5, fontWeight: "700" }}>{label}</Text>
    </View>
  );
}

function Skeleton({ styles, label }: { styles: ReturnType<typeof makeStyles>; label: string }) {
  return (
    <View style={styles.card}>
      <ActivityIndicator color="#A855F7" />
      <Text style={styles.subText}>{label}</Text>
    </View>
  );
}

function Empty({ styles, label }: { styles: ReturnType<typeof makeStyles>; label: string }) {
  return (
    <View style={styles.empty}>
      <Ionicons name="file-tray-outline" size={28} color={styles._muted} />
      <Text style={styles.emptyText}>{label}</Text>
    </View>
  );
}

function Field({
  styles,
  label,
  value,
  onChangeText,
  multiline,
}: {
  styles: ReturnType<typeof makeStyles>;
  label: string;
  value: string;
  onChangeText: (value: string) => void;
  multiline?: boolean;
}) {
  return (
    <View>
      <Text style={styles.fieldLabel}>{label}</Text>
      <TextInput
        value={value}
        onChangeText={onChangeText}
        multiline={multiline}
        placeholderTextColor={styles._muted}
        style={[styles.fieldInput, multiline && styles.textArea]}
      />
    </View>
  );
}

function socialMeta(name: string) {
  const key = socialKey(name);
  return SOCIAL_META[key] ?? SOCIAL_META[name.toLowerCase()] ?? { icon: "link" as const, color: "#7C3AED" };
}

function socialKey(name: string) {
  return name.toLowerCase().replace(/[^a-z]/g, "");
}

function formatDate(value: string) {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "Date inconnue";
  return date.toLocaleDateString("fr-FR", { day: "2-digit", month: "short", year: "numeric" });
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0712" : "#F8FAFC";
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.08)" : "rgba(15,23,42,0.08)";
  const text = isDark ? "#F8FAFC" : "#0F172A";
  const muted = isDark ? "#94A3B8" : "#64748B";
  const subtle = isDark ? "rgba(255,255,255,0.05)" : "rgba(15,23,42,0.04)";
  return Object.assign(StyleSheet.create({
    wrap: { flex: 1, backgroundColor: bg },
    scroll: { padding: 10, gap: 10, paddingBottom: 90 },
    row: { flexDirection: "row", alignItems: "center", gap: 7 },
    tabBar: { flexDirection: "row", flexWrap: "wrap", gap: 6, paddingHorizontal: 10, paddingBottom: 5 },
    tab: { flexGrow: 1, flexBasis: "30%", flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 5, height: 34, borderRadius: 12, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    tabActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    tabText: { color: text, fontSize: 10.5, fontWeight: "900" },
    hero: { borderRadius: 16, padding: 13, gap: 5 },
    heroBadge: { width: 30, height: 30, borderRadius: 10, backgroundColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
    heroEyebrow: { color: "#FACC15", fontSize: 9, fontWeight: "900", letterSpacing: 1 },
    heroTitle: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
    heroStats: { flexDirection: "row", paddingTop: 8, marginTop: 4, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.18)" },
    syncNote: { color: "rgba(255,255,255,0.82)", fontSize: 9, fontWeight: "700" },
    searchBox: { flexDirection: "row", alignItems: "center", gap: 7, height: 38, paddingHorizontal: 10, borderRadius: 12, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    searchInput: { flex: 1, color: text, fontSize: 11.5, fontWeight: "700", paddingVertical: 0 },
    card: { backgroundColor: cardBg, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border, gap: 8 },
    productAffiliateRow: { paddingTop: 9, marginTop: 2, borderTopWidth: 1, borderTopColor: border, gap: 8 },
    productAffiliateIcon: { width: 34, height: 34, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.12)" },
    commissionFields: { flexDirection: "row", alignItems: "center", gap: 7 },
    commissionUnit: { minWidth: 22, color: "#A855F7", fontSize: 10, fontWeight: "900" },
    cardTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    subText: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    kpiGrid: { flexDirection: "row", gap: 6 },
    miniKpi: { flex: 1, backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, padding: 10, alignItems: "center" },
    miniKpiValue: { fontSize: 15, fontWeight: "900" },
    miniKpiLabel: { color: muted, fontSize: 9, fontWeight: "800" },
    sectionLabel: { color: muted, fontSize: 9.5, fontWeight: "900", letterSpacing: 1 },
    smallBtn: { flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 9, paddingVertical: 6, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.12)", borderWidth: 1, borderColor: "rgba(168,85,247,0.35)" },
    smallBtnText: { color: "#A855F7", fontSize: 10, fontWeight: "900" },
    followerRow: { flexDirection: "row", alignItems: "center", gap: 9, padding: 10, backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: border },
    avatar: { width: 40, height: 40, borderRadius: 20, backgroundColor: subtle },
    avatarFallback: { alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.18)" },
    avatarText: { color: "#A855F7", fontSize: 14, fontWeight: "900" },
    fName: { color: text, fontSize: 12.5, fontWeight: "900", flex: 1 },
    fMeta: { color: muted, fontSize: 9.5, fontWeight: "700" },
    tierChip: { paddingHorizontal: 7, paddingVertical: 2, borderRadius: 999, backgroundColor: "rgba(6,182,212,0.14)" },
    tierText: { color: "#06B6D4", fontSize: 8.5, fontWeight: "900" },
    onlineDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: "#22C55E" },
    iconAction: { width: 30, height: 30, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.12)" },
    followerActions: { alignItems: "flex-end", gap: 6 },
    actionPill: { minHeight: 28, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 5, paddingHorizontal: 9, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.12)", borderWidth: 1, borderColor: "rgba(168,85,247,0.28)" },
    actionPillText: { color: "#A855F7", fontSize: 9, fontWeight: "900" },
    dangerPill: { backgroundColor: isDark ? "rgba(239,68,68,0.14)" : "rgba(239,68,68,0.08)", borderColor: "rgba(239,68,68,0.28)" },
    socialCard: { flexDirection: "row", alignItems: "center", gap: 10, padding: 11, backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: border },
    socialIcon: { width: 40, height: 40, borderRadius: 13, alignItems: "center", justifyContent: "center" },
    socialName: { color: text, fontSize: 12.5, fontWeight: "900", flex: 1 },
    socialHandle: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    socialMetric: { color: "#22C55E", fontSize: 9, fontWeight: "900", marginTop: 3 },
    statusPill: { paddingHorizontal: 7, paddingVertical: 2, borderRadius: 999 },
    statusText: { fontSize: 8, fontWeight: "900" },
    campaignIcon: { width: 38, height: 38, borderRadius: 12, alignItems: "center", justifyContent: "center" },
    sliderCard: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: border },
    sliderImage: { width: 72, height: 52, borderRadius: 10, backgroundColor: subtle },
    sliderImageFallback: { width: 72, height: 52, borderRadius: 10, backgroundColor: subtle, alignItems: "center", justifyContent: "center" },
    bannerPicker: { height: 180, borderRadius: 14, overflow: "hidden", backgroundColor: subtle, borderWidth: 1, borderColor: border, alignItems: "center", justifyContent: "center" },
    bannerPickerImage: { width: "100%", height: "100%", resizeMode: "cover" },
    bannerPickerOverlay: { position: "absolute", left: 10, bottom: 10, flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 10, paddingVertical: 7, borderRadius: 10, backgroundColor: "rgba(15,23,42,0.78)" },
    bannerPickerText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "900" },
    empty: { alignItems: "center", justifyContent: "center", paddingVertical: 42, gap: 8 },
    emptyText: { color: muted, fontSize: 11, fontWeight: "800" },
    modalRoot: { flex: 1, backgroundColor: bg },
    modalTop: { flexDirection: "row", alignItems: "center", gap: 8, padding: 12, borderBottomWidth: 1, borderBottomColor: border },
    iconBtn: { width: 36, height: 36, borderRadius: 18, alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    modalTitle: { flex: 1, color: text, fontSize: 15, fontWeight: "900", textAlign: "center" },
    modalBody: { padding: 12, gap: 12, paddingBottom: 40 },
    modalHint: { color: muted, fontSize: 11, fontWeight: "700", lineHeight: 16 },
    formHeaderCard: { padding: 12, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border, gap: 3 },
    formHeaderTitle: { color: text, fontSize: 15, fontWeight: "900" },
    editSocialRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    fieldLabel: { color: muted, fontSize: 9.5, fontWeight: "900", marginBottom: 4 },
    fieldInput: { height: 38, borderRadius: 11, paddingHorizontal: 10, backgroundColor: subtle, borderWidth: 1, borderColor: border, color: text, fontSize: 11.5, fontWeight: "700" },
    textArea: { height: 110, paddingTop: 10, textAlignVertical: "top" },
    twoCol: { gap: 12 },
    choiceRow: { flexDirection: "row", flexWrap: "wrap", gap: 7 },
    choiceChip: { minHeight: 34, borderRadius: 999, alignItems: "center", justifyContent: "center", paddingHorizontal: 11, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    choiceChipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    choiceText: { color: text, fontSize: 10.5, fontWeight: "900" },
    primaryBtn: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 7, minHeight: 42, borderRadius: 13, backgroundColor: "#7C3AED", paddingHorizontal: 12 },
    primaryBtnText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
    errorText: { color: "#EF4444", fontSize: 10.5, fontWeight: "800" },
    successText: { color: "#22C55E", fontSize: 10.5, fontWeight: "800" },
  }), { _muted: muted, _text: text });
}
