import React, { useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import * as ImagePicker from "expo-image-picker";
import {
  ActivityIndicator,
  Switch,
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
import { vendorPalette } from "./vendorUi";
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
import { SkeletonList } from "../../components/common/SkeletonBlocks";

type Tab = "followers" | "affiliates" | "campaigns" | "messages";
type MarketingAudience = "followers" | "birthdays" | "new_users";

const TABS: { key: Tab; label: string }[] = [
  { key: "followers", label: "Abonnés" },
  { key: "affiliates", label: "Affiliation" },
  { key: "campaigns", label: "Campagnes" },
  { key: "messages", label: "Messages" },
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
  button_color: "#C8441A",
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
  const [affSub, setAffSub] = useState<"affiliates" | "ambassadors">("affiliates");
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
    if (tab === "affiliates") void loadAffiliates();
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
      button_color: slider.button_color || "#C8441A",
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
      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled"
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor="#C8441A" />}
      >
        <View style={styles.tabs}>
          {TABS.map((item) => (
            <Pressable key={item.key} accessibilityRole="tab" accessibilityState={{ selected: tab === item.key }} onPress={() => setTab(item.key)} style={[styles.tab, tab === item.key && styles.tabActive]}>
              <Text style={[styles.tabText, tab === item.key && styles.tabTextOn]} numberOfLines={1}>{item.label}{item.key === "followers" && marketing ? ` ${marketing.followers.length}` : ""}</Text>
            </Pressable>
          ))}
        </View>

        {tab === "followers" ? <View style={styles.summary}>
          <SummaryCell styles={styles} value={String(marketing?.stats?.followers ?? 0)} label="Abonnés" />
          <View style={styles.summarySep} />
          <SummaryCell styles={styles} value={String(marketing?.stats?.active_followers ?? 0)} label="Actifs" />
          <View style={styles.summarySep} />
          <SummaryCell styles={styles} value={String(marketing?.stats?.sliders ?? 0)} label="Bannières" />
        </View> : null}
        {actionError ? <Text style={styles.errorText}>{actionError}</Text> : null}

        {tab === "followers" ? <View style={styles.searchBox}>
          <Ionicons name="search" size={15} color={styles._muted} />
          <TextInput value={search} onChangeText={setSearch} placeholder="Rechercher un abonné" placeholderTextColor={styles._muted} style={styles.searchInput} />
        </View> : null}

        {loading && !marketing && tab !== "messages" && tab !== "affiliates" ? <Skeleton styles={styles} label="Chargement…" /> : null}
        {tab === "followers" && marketing ? <FollowersView styles={styles} search={search} followers={marketing.followers} onMessage={openMessage} onDelete={removeFollower} /> : null}
        {tab === "affiliates" ? (
          <>
            <View style={styles.segment}>
              {([["affiliates", "Affiliés"], ["ambassadors", "Ambassadeurs"]] as const).map(([key, label]) => (
                <Pressable key={key} accessibilityRole="tab" accessibilityState={{ selected: affSub === key }} onPress={() => setAffSub(key)} style={[styles.segItem, affSub === key && styles.segItemOn]}>
                  <Text style={[styles.segText, affSub === key && styles.segTextOn]}>{label}</Text>
                </Pressable>
              ))}
            </View>
            {affSub === "affiliates" ? (
              <>
                <AmbassadorsView styles={styles} search="" affiliates={affiliates.filter((item) => item.role !== "ambassador")} stats={affiliateStats} loading={affiliatesLoading} busy={savingAction} onChange={changeAffiliate} mode="affiliates" />
                <ProductAffiliateSettings styles={styles} products={affiliateProducts} busy={savingAction} onSave={saveProductAffiliate} />
              </>
            ) : (
              <AmbassadorsView styles={styles} search="" affiliates={affiliates.filter((item) => item.role === "ambassador")} stats={affiliateStats} loading={affiliatesLoading} busy={savingAction} onChange={changeAffiliate} mode="ambassadors" />
            )}
          </>
        ) : null}
        {tab === "campaigns" && marketing ? (
          <>
            <CampaignsView styles={styles} search="" sliders={marketing.sliders ?? []} onCreate={() => openSliderEditor()} onEdit={openSliderEditor} onDelete={removeSlider} />
            <Text style={[styles.sectionLabel, { marginTop: 6 }]}>Réseaux sociaux</Text>
            <SocialView styles={styles} search="" socials={marketing.socials} onEdit={openSocialEditor} />
          </>
        ) : null}
        {tab === "messages" ? <MarketingMessagesView styles={styles} boutiqueId={boutiqueId} sessionId={sessionId} followerCount={marketing?.followers.length ?? 0} /> : null}
        {!marketing && !loading && (tab === "followers" || tab === "campaigns") ? <Empty styles={styles} label={error ? `Marketing non chargé : ${error}` : "Marketing non chargé pour cette boutique."} /> : null}
      </ScrollView>

      <Modal visible={socialEditorOpen} animationType="slide" onRequestClose={() => setSocialEditorOpen(false)}>
        <View style={styles.modalRoot}>
          <View style={styles.modalTop}>
            <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setSocialEditorOpen(false)}>
              <Ionicons name="close" size={18} color={styles._text} />
            </Pressable>
            <Text style={styles.modalTitle}>Réseaux sociaux</Text>
            <View style={{ width: 36 }} />
          </View>
          <ScrollView contentContainerStyle={styles.modalBody}>
            <Text style={styles.modalHint}>Ajoutez les liens de vos réseaux. Un lien vide n'est pas affiché.</Text>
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
              <Text style={styles.primaryBtnText}>Enregistrer</Text>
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
            <Text style={styles.modalTitle}>{sliderEditor?.id ? "Modifier la bannière" : "Nouvelle bannière"}</Text>
            <View style={{ width: 36 }} />
          </View>
          <ScrollView contentContainerStyle={styles.modalBody}>
            <View style={styles.formHeaderCard}>
              <Text style={styles.formHeaderTitle}>Bannière de la boutique</Text>
              <Text style={styles.subText}>Une image, un titre court et, si besoin, un bouton vers une page.</Text>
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

function SummaryCell({ styles, value, label }: { styles: ReturnType<typeof makeStyles>; value: string; label: string }) {
  return (
    <View style={{ flex: 1, alignItems: "center", gap: 2 }}>
      <Text style={styles.summaryValue}>{value}</Text>
      <Text style={styles.summaryLabel}>{label}</Text>
    </View>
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
  const sales = affiliates.reduce((n, a) => n + Number(a.sales || 0), 0);
  const revenue = affiliates.reduce((n, a) => n + Number(a.generated_revenue || 0), 0);
  return (
    <>
      <View style={styles.statStrip}>
        <StatCell styles={styles} value={String(affiliates.length)} label={mode === "ambassadors" ? "Ambassadeurs" : "Affiliés"} />
        <StatCell styles={styles} value={String(sales || stats.sales || 0)} label="Ventes" divider />
        <StatCell styles={styles} value={formatMoney(revenue || stats.generated_revenue)} label="Générés" divider />
      </View>
      <Text style={styles.introText}>
        {mode === "ambassadors"
          ? "Clients que vous avez nommés ambassadeurs : ils touchent la commission ambassadeur de chaque produit."
          : "Clients qui partagent vos produits. Ils touchent une commission sur chaque vente livrée grâce à leur lien."}
      </Text>
      {loading && affiliates.length === 0 ? <ActivityIndicator color="#C8441A" style={{ marginVertical: 18 }} /> : null}
      {visible.length > 0 ? (
        <View style={styles.listCard}>
          {visible.map((affiliate, i) => {
            const ambassador = affiliate.role === "ambassador";
            const suspended = affiliate.status === "suspended";
            const avatar = resolvePhotoUri(affiliate.photo, "");
            return (
              <View key={`${affiliate.membership_id}-${affiliate.affiliate_cust_id}`} style={[styles.followerRow, i > 0 && styles.listDivider, suspended && { opacity: 0.55 }]}>
                {avatar ? <Image source={{ uri: avatar }} style={styles.avatar} /> : <View style={[styles.avatar, styles.avatarFallback]}><Text style={styles.avatarText}>{(affiliate.name || "A").charAt(0).toUpperCase()}</Text></View>}
                <View style={{ flex: 1, minWidth: 0, gap: 1 }}>
                  <View style={styles.row}>
                    <Text style={[styles.fName, { flex: 0, flexShrink: 1 }]} numberOfLines={1}>{affiliate.name || "Affilié"}</Text>
                    {ambassador ? <Ionicons name="star" size={11} color="#C8441A" /> : null}
                    {suspended ? <Text style={styles.mutedTag}>En pause</Text> : null}
                  </View>
                  <Text style={styles.fMeta} numberOfLines={1}>{`${affiliate.affiliate_code || "Code en attente"} · ${Number(affiliate.commission_rate || 0).toLocaleString("fr-FR", { maximumFractionDigits: 1 })} % · ${affiliate.clicks || 0} clic${Number(affiliate.clicks || 0) > 1 ? "s" : ""}`}</Text>
                </View>
                <View style={{ alignItems: "flex-end" }}>
                  <Text style={styles.rowValue}>{formatMoney(affiliate.generated_revenue)}</Text>
                  <Text style={styles.fMeta}>{`${affiliate.sales || 0} vente${Number(affiliate.sales || 0) > 1 ? "s" : ""}`}</Text>
                </View>
                <Pressable accessibilityRole="button" accessibilityLabel={ambassador ? "Retirer le statut d'ambassadeur" : "Nommer ambassadeur"} disabled={busy} hitSlop={6} onPress={() => onChange(affiliate, ambassador ? "affiliate" : "ambassador", "active")} style={[styles.iconAction, ambassador && styles.iconActionOn]}>
                  <Ionicons name={ambassador ? "star" : "star-outline"} size={14} color={ambassador ? "#FFFFFF" : styles._text} />
                </Pressable>
                <Pressable accessibilityRole="button" accessibilityLabel={suspended ? "Réactiver" : "Mettre en pause"} disabled={busy} hitSlop={6} onPress={() => onChange(affiliate, affiliate.role, suspended ? "active" : "suspended")} style={styles.iconAction}>
                  <Ionicons name={suspended ? "play" : "pause"} size={13} color={styles._text} />
                </Pressable>
              </View>
            );
          })}
        </View>
      ) : null}
      {!loading && visible.length === 0 ? <Empty styles={styles} label={mode === "ambassadors" ? "Aucun ambassadeur. Nommez-en un depuis la liste des affiliés (étoile)." : "Aucun affilié pour l'instant. Activez l'affiliation sur vos produits ci-dessous : vos clients pourront les partager."} /> : null}
    </>
  );
}

function StatCell({ styles, value, label, divider }: { styles: ReturnType<typeof makeStyles>; value: string; label: string; divider?: boolean }) {
  return (
    <View style={[styles.statCell, divider && styles.statDivider]}>
      <Text style={styles.statValue} numberOfLines={1} adjustsFontSizeToFit>{value}</Text>
      <Text style={styles.statLabel}>{label}</Text>
    </View>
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
  const active = products.filter((p) => Number(p.affiliate_enabled) === 1 || p.affiliate_enabled === true).length;
  return (
    <>
      <View style={[styles.row, { marginTop: 8 }]}>
        <Text style={[styles.sectionLabel, { flex: 1 }]}>Produits commissionnés</Text>
        <Text style={styles.fMeta}>{`${active}/${products.length} actif${active > 1 ? "s" : ""}`}</Text>
      </View>
      {products.length ? (
        <View style={styles.listCard}>
          {products.map((product, i) => (
            <AffiliateProductRow key={product.product_id} styles={styles} product={product} busy={busy} onSave={onSave} first={i === 0} />
          ))}
        </View>
      ) : <Empty styles={styles} label="Aucun produit publié dans cette boutique." />}
    </>
  );
}

function AffiliateProductRow({
  styles,
  product,
  busy,
  onSave,
  first,
}: {
  styles: ReturnType<typeof makeStyles>;
  product: VendorAffiliateProduct;
  busy: boolean;
  onSave: (product: VendorAffiliateProduct, changes: Partial<VendorAffiliateProduct>) => void;
  first?: boolean;
}) {
  const [type, setType] = useState<"percent" | "fixed">(product.commission_type || "percent");
  const [standard, setStandard] = useState(String(product.standard_commission ?? 5));
  const [ambassador, setAmbassador] = useState(String(product.ambassador_commission ?? 10));
  const [open, setOpen] = useState(false);
  const enabled = Number(product.affiliate_enabled) === 1 || product.affiliate_enabled === true;
  const affCoupons = Number(product.allow_affiliate_coupons) === 1 || product.allow_affiliate_coupons === true;
  const ambCoupons = Number(product.allow_ambassador_coupons) === 1 || product.allow_ambassador_coupons === true;
  const unit = type === "percent" ? "%" : "FC";

  useEffect(() => {
    setType(product.commission_type || "percent");
    setStandard(String(product.standard_commission ?? 5));
    setAmbassador(String(product.ambassador_commission ?? 10));
  }, [product.product_id, product.commission_type, product.standard_commission, product.ambassador_commission]);

  return (
    <View style={[styles.productAffiliateRow, !first && styles.listDivider]}>
      <View style={styles.row}>
        <Pressable accessibilityRole="button" accessibilityState={{ expanded: open }} disabled={!enabled} onPress={() => setOpen((v) => !v)} style={{ flex: 1, minWidth: 0 }}>
          <Text style={styles.fName} numberOfLines={1}>{product.name}</Text>
          <Text style={styles.fMeta} numberOfLines={1}>
            {enabled ? `Affilié ${product.standard_commission ?? standard} ${unit} · ambassadeur ${product.ambassador_commission ?? ambassador} ${unit}` : `${formatMoney(product.price)} · non partagé`}
          </Text>
        </Pressable>
        {enabled ? (
          <Pressable accessibilityRole="button" accessibilityLabel="Régler les commissions" hitSlop={6} onPress={() => setOpen((v) => !v)} style={styles.iconAction}>
            <Ionicons name={open ? "chevron-up" : "options-outline"} size={14} color={styles._text} />
          </Pressable>
        ) : null}
        <Switch disabled={busy} value={enabled} onValueChange={(v) => { onSave(product, { affiliate_enabled: v ? 1 : 0 }); if (!v) setOpen(false); }} trackColor={{ false: "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
      </View>
      {enabled && open ? (
        <View style={styles.commissionBox}>
          <View style={styles.segment}>
            {([["percent", "Pourcentage"], ["fixed", "Montant fixe"]] as const).map(([k, label]) => (
              <Pressable key={k} accessibilityRole="tab" accessibilityState={{ selected: type === k }} onPress={() => setType(k)} style={[styles.segItem, type === k && styles.segItemOn]}>
                <Text style={[styles.segText, type === k && styles.segTextOn]}>{label}</Text>
              </Pressable>
            ))}
          </View>
          <View style={styles.commissionFields}>
            <View style={{ flex: 1, gap: 3 }}>
              <Text style={styles.fieldLabel}>{`Affilié (${unit})`}</Text>
              <TextInput value={standard} onChangeText={setStandard} keyboardType="decimal-pad" style={styles.fieldInput} />
            </View>
            <View style={{ flex: 1, gap: 3 }}>
              <Text style={styles.fieldLabel}>{`Ambassadeur (${unit})`}</Text>
              <TextInput value={ambassador} onChangeText={setAmbassador} keyboardType="decimal-pad" style={styles.fieldInput} />
            </View>
          </View>
          <View style={styles.switchLine}>
            <Text style={styles.switchLineText}>Coupons des affiliés</Text>
            <Switch disabled={busy} value={affCoupons} onValueChange={(v) => onSave(product, { allow_affiliate_coupons: v ? 1 : 0 })} trackColor={{ false: "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
          </View>
          <View style={styles.switchLine}>
            <Text style={styles.switchLineText}>Coupons des ambassadeurs</Text>
            <Switch disabled={busy} value={ambCoupons} onValueChange={(v) => onSave(product, { allow_ambassador_coupons: v ? 1 : 0 })} trackColor={{ false: "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
          </View>
          <Pressable disabled={busy} onPress={() => { onSave(product, { commission_type: type, standard_commission: Number(standard.replace(",", ".")) || 0, ambassador_commission: Number(ambassador.replace(",", ".")) || 0 }); setOpen(false); }} style={[styles.primaryBtn, { minHeight: 36 }]}>
            {busy ? <ActivityIndicator color="#FFFFFF" /> : null}
            <Text style={styles.primaryBtnText}>Enregistrer les commissions</Text>
          </Pressable>
        </View>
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
      <Text style={styles.sectionLabel}>{q ? `${visible.length} résultat${visible.length > 1 ? "s" : ""}` : `${followers.length} abonné${followers.length > 1 ? "s" : ""}`}</Text>
      <View style={styles.listCard}>
        {visible.map((f, i) => (
          <View key={`${f.id}-${f.since}`} style={[styles.followerRow, i > 0 && styles.listDivider]}>
            {f.avatar_url ? (
              <Image source={{ uri: f.avatar_url }} style={styles.avatar} />
            ) : (
              <View style={[styles.avatar, styles.avatarFallback]}><Text style={styles.avatarText}>{String(f.name || "?").charAt(0).toUpperCase()}</Text></View>
            )}
            <View style={{ flex: 1, minWidth: 0 }}>
              <Text style={styles.fName} numberOfLines={1}>{f.name}</Text>
              <Text style={styles.fMeta} numberOfLines={1}>{`Abonné depuis le ${formatDate(f.since)}${f.segment && f.segment !== "Abonne" ? ` · ${f.segment}` : ""}`}</Text>
            </View>
            <Pressable accessibilityRole="button" accessibilityLabel={`Écrire à ${f.name}`} hitSlop={6} style={styles.iconAction} onPress={() => onMessage(f)}>
              <Ionicons name="chatbubble-outline" size={14} color={styles._text} />
            </Pressable>
            <Pressable accessibilityRole="button" accessibilityLabel={`Retirer ${f.name}`} hitSlop={6} style={styles.iconAction} onPress={() => onDelete(f)}>
              <Ionicons name="trash-outline" size={14} color="#B91C1C" />
            </Pressable>
          </View>
        ))}
      </View>
      {visible.length === 0 ? <Empty styles={styles} label={q ? "Aucun abonné ne correspond." : "Pas encore d'abonnés. Partagez votre boutique et passez en live pour en gagner."} /> : null}
    </>
  );
}

function SocialView({ styles, socials, search, onEdit }: { styles: ReturnType<typeof makeStyles>; socials: MarketingSocial[]; search: string; onEdit: () => void }) {
  const q = search.trim().toLowerCase();
  const visible = socials.filter((s) => !q || `${s.name} ${s.url}`.toLowerCase().includes(q));
  return (
    <>
      <View style={styles.row}>
        <Text style={[styles.sectionLabel, { flex: 1 }]}>Liens affichés sur votre boutique</Text>
        <Pressable accessibilityRole="button" style={styles.smallBtn} onPress={onEdit}>
          <Ionicons name="create-outline" size={12} color="#C8441A" />
          <Text style={styles.smallBtnText}>Modifier</Text>
        </Pressable>
      </View>
      {visible.length ? <View style={styles.listCard}>{visible.map((s, i) => {
        const meta = socialMeta(s.name);
        return (
          <View key={s.name} style={[styles.socialCard, i > 0 && styles.listDivider]}>
            <View style={styles.socialIcon}>
              <Ionicons name={meta.icon} size={16} color={styles._text} />
            </View>
            <View style={{ flex: 1 }}>
              <View style={styles.row}>
                <Text style={styles.socialName}>{s.name}</Text>
                <Text style={[styles.statusText, { color: s.active ? "#15803D" : styles._muted }]}>{s.active ? "Lié" : "Non lié"}</Text>
              </View>
              <Text style={styles.socialHandle} numberOfLines={1}>{s.url || "Aucun lien"}{s.url ? ` · ${s.clicks || 0} clic${(s.clicks || 0) > 1 ? "s" : ""}` : ""}</Text>
            </View>
          </View>
        );
      })}</View> : null}
      {visible.length === 0 ? <Empty styles={styles} label="Aucun réseau affiché. Ajoutez un lien pour l'activer." /> : null}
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
        <Text style={[styles.sectionLabel, { flex: 1 }]}>Bannières de votre boutique</Text>
        <Pressable accessibilityRole="button" style={styles.smallBtn} onPress={onCreate}>
          <Ionicons name="add" size={12} color="#C8441A" />
          <Text style={styles.smallBtnText}>Ajouter</Text>
        </Pressable>
      </View>
      {visible.length ? <View style={styles.listCard}>{visible.map((slider, i) => (
        <View key={slider.id} style={[styles.sliderCard, i > 0 && styles.listDivider]}>
          {slider.photo_url ? <Image source={{ uri: slider.photo_url }} style={styles.sliderImage} /> : <View style={styles.sliderImageFallback}><Ionicons name="image-outline" size={24} color={styles._muted} /></View>}
          <View style={{ flex: 1, gap: 4 }}>
            <Text style={styles.cardTitle} numberOfLines={1}>{slider.heading || "Bannière sans titre"}</Text>
            <Text style={styles.subText} numberOfLines={2}>{slider.content || "Aucun texte"}</Text>
            {slider.button_text ? <Text style={styles.socialHandle} numberOfLines={1}>{`Bouton « ${slider.button_text} »`}</Text> : null}
          </View>
          <View style={styles.row}>
            <Pressable accessibilityRole="button" accessibilityLabel="Modifier" style={styles.iconAction} onPress={() => onEdit(slider)}><Ionicons name="create-outline" size={14} color={styles._text} /></Pressable>
            <Pressable accessibilityRole="button" accessibilityLabel="Supprimer" style={styles.iconAction} onPress={() => onDelete(slider)}><Ionicons name="trash-outline" size={14} color="#B91C1C" /></Pressable>
          </View>
        </View>
      ))}</View> : null}
      {visible.length === 0 ? <Empty styles={styles} label="Aucune bannière. Ajoutez-en une : elle s'affiche en haut de votre boutique." /> : null}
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
  const [campaignMedia, setCampaignMedia] = useState<Array<{ uri: string; name?: string | null; mimeType?: string | null; kind: "image" | "video" }>>([]);
  const pickCampaignMedia = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) { setStatus({ tone: "error", text: "Autorisez l'accès aux photos pour joindre un fichier." }); return; }
    const res = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ["images", "videos"], allowsMultipleSelection: true, selectionLimit: 4, quality: 0.85, videoMaxDuration: 120 });
    if (res.canceled) return;
    const picked = res.assets.map((a) => ({ uri: a.uri, name: a.fileName, mimeType: a.mimeType, kind: (a.type === "video" ? "video" : "image") as "image" | "video" }));
    setCampaignMedia((prev) => [...prev, ...picked].slice(0, 4));
  };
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
        ? { tone: "success", text: "Réponse automatique enregistrée." }
        : { tone: "error", text: (res.ok ? res.data?.error : res.error) || "Enregistrement impossible." });
    } finally {
      setBusy(false);
    }
  };

  const sendCampaign = async () => {
    if (!sessionId || (!campaignMessage.trim() && campaignMedia.length === 0)) return;
    setBusy(true);
    setStatus(null);
    try {
      const res = await sendVendorAudienceMessage(audience, campaignMessage.trim(), { sessionId, boutiqueId }, campaignMedia);
      if (res.ok && res.data?.success) {
        setStatus({ tone: "success", text: `Message envoyé à ${Number(res.data.sent || 0)} client(s).` });
        setCampaignMessage("");
        setCampaignMedia([]);
      } else {
        setStatus({ tone: "error", text: (res.ok ? res.data?.error : res.error) || "Envoi impossible." });
      }
    } finally {
      setBusy(false);
    }
  };

  const audienceOptions: Array<{ key: MarketingAudience; label: string; hint: string }> = [
    { key: "followers", label: "Abonnés", hint: `${followerCount} abonné${followerCount > 1 ? "s" : ""} de la boutique` },
    { key: "birthdays", label: "Anniversaires", hint: "Abonnés dont c'est l'anniversaire aujourd'hui" },
    { key: "new_users", label: "Nouveaux", hint: "Abonnés inscrits depuis moins de 30 jours" },
  ];

  return (
    <>
      <View style={styles.card}>
        <View style={styles.row}>
          <View style={{ flex: 1 }}>
            <Text style={styles.cardTitle}>Réponse automatique</Text>
            <Text style={styles.subText}>Envoyée au premier message d'un client, dans la même conversation.</Text>
          </View>
          <Switch value={autoReplyEnabled} onValueChange={setAutoReplyEnabled} trackColor={{ false: "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
        </View>
        <TextInput
          value={autoReplyMessage}
          onChangeText={setAutoReplyMessage}
          placeholder="Bonjour, merci pour votre message. Nous vous répondons rapidement."
          placeholderTextColor={styles._muted}
          multiline
          style={[styles.fieldInput, styles.textArea]}
        />
        <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={saveAutoReply} disabled={busy}>
          {busy ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="save-outline" size={14} color="#FFFFFF" />}
          <Text style={styles.primaryBtnText}>Enregistrer</Text>
        </Pressable>
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Message à un groupe de clients</Text>
        <Text style={styles.subText}>Chaque client le reçoit dans sa conversation avec votre boutique et peut vous répondre.</Text>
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
          placeholder="Votre message (nouveautés, offre, live à venir…)"
          placeholderTextColor={styles._muted}
          multiline
          style={[styles.fieldInput, styles.textArea]}
        />
        <View style={{ flexDirection: "row", flexWrap: "wrap", gap: 8, alignItems: "center" }}>
          {campaignMedia.map((m, i) => (
            <View key={`${m.uri}-${i}`} style={{ width: 56, height: 56, borderRadius: 10, overflow: "hidden", backgroundColor: "#00000022" }}>
              <Image source={{ uri: m.uri }} style={{ width: "100%", height: "100%" }} />
              {m.kind === "video" ? <View style={{ position: "absolute", left: 4, bottom: 4, borderRadius: 8, backgroundColor: "rgba(0,0,0,0.55)", padding: 2 }}><Ionicons name="play" size={10} color="#FFFFFF" /></View> : null}
              <Pressable accessibilityRole="button" accessibilityLabel="Retirer" hitSlop={6} onPress={() => setCampaignMedia((prev) => prev.filter((_, idx) => idx !== i))} style={{ position: "absolute", top: 3, right: 3, width: 18, height: 18, borderRadius: 9, backgroundColor: "rgba(0,0,0,0.6)", alignItems: "center", justifyContent: "center" }}>
                <Ionicons name="close" size={11} color="#FFFFFF" />
              </Pressable>
            </View>
          ))}
          {campaignMedia.length < 4 ? (
            <Pressable accessibilityRole="button" onPress={() => void pickCampaignMedia()} style={{ height: 34, paddingHorizontal: 12, borderRadius: 17, borderWidth: 1, borderColor: "#C8441A", flexDirection: "row", alignItems: "center", gap: 6 }}>
              <Ionicons name="images-outline" size={14} color="#C8441A" />
              <Text style={{ color: "#C8441A", fontSize: 12, fontWeight: "800" }}>{campaignMedia.length ? "Ajouter" : "Photo ou vidéo"}</Text>
            </Pressable>
          ) : null}
        </View>
        <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={sendCampaign} disabled={busy || (!campaignMessage.trim() && campaignMedia.length === 0)}>
          {busy ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="send" size={14} color="#FFFFFF" />}
          <Text style={styles.primaryBtnText}>Envoyer</Text>
        </Pressable>
      </View>

      {status ? <Text style={status.tone === "success" ? styles.successText : styles.errorText}>{status.text}</Text> : null}
    </>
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

function Skeleton({ styles, label }: { styles: ReturnType<typeof makeStyles>; label: string }) {
  return (
    <View style={styles.card} accessibilityLabel={label}>
      <SkeletonList rows={4} avatar={40} round />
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
  return SOCIAL_META[key] ?? SOCIAL_META[name.toLowerCase()] ?? { icon: "link" as const, color: "#C8441A" };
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
  const pal = vendorPalette(isDark);
  const bg = pal.bg;
  const cardBg = pal.card;
  const border = pal.border;
  const text = pal.text;
  const muted = pal.muted;
  const subtle = pal.raised;
  return Object.assign(StyleSheet.create({
    wrap: { flex: 1, backgroundColor: bg },
    scroll: { padding: 12, gap: 10, paddingBottom: 110 },
    row: { flexDirection: "row", alignItems: "center", gap: 7 },
    tabs: { flexDirection: "row", backgroundColor: cardBg, borderRadius: 14, padding: 4, borderWidth: 1, borderColor: border },
    tab: { flex: 1, height: 34, borderRadius: 12, alignItems: "center", justifyContent: "center", paddingHorizontal: 2 },
    tabActive: { backgroundColor: pal.ink },
    tabText: { color: muted, fontSize: 12, fontWeight: "800" },
    tabTextOn: { color: pal.onInk },
    summary: { flexDirection: "row", alignItems: "center", backgroundColor: cardBg, borderRadius: 14, paddingVertical: 14, borderWidth: 1, borderColor: border },
    summarySep: { width: 1, height: 34, backgroundColor: border },
    summaryValue: { color: text, fontSize: 17, fontWeight: "900" },
    summaryLabel: { color: muted, fontSize: 11.5 },
    subTabs: { flexDirection: "row", gap: 8 },
    searchBox: { flexDirection: "row", alignItems: "center", gap: 7, height: 40, paddingHorizontal: 14, borderRadius: 20, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    searchInput: { flex: 1, color: text, fontSize: 13, fontWeight: "700", paddingVertical: 0 },
    card: { backgroundColor: cardBg, borderRadius: 12, padding: 12, borderWidth: 1, borderColor: border, gap: 8 },
    productAffiliateRow: { paddingHorizontal: 12, paddingVertical: 9 },
    productAffiliateIcon: { width: 34, height: 34, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(200,68,26,0.12)" },
    commissionFields: { flexDirection: "row", alignItems: "center", gap: 7 },
    commissionUnit: { minWidth: 22, color: "#C8441A", fontSize: 13, fontWeight: "900" },
    cardTitle: { color: text, fontSize: 13, fontWeight: "900" },
    subText: { color: muted, fontSize: 12, fontWeight: "700", marginTop: 1 },
    kpiGrid: { flexDirection: "row", gap: 6 },
    miniKpi: { flex: 1, backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, padding: 10, alignItems: "center" },
    miniKpiValue: { fontSize: 13.5, fontWeight: "900" },
    miniKpiLabel: { color: muted, fontSize: 12, fontWeight: "800" },
    sectionLabel: { color: muted, fontSize: 11.5, fontWeight: "800" },
    smallBtn: { flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 9, paddingVertical: 6, borderRadius: 999, backgroundColor: "rgba(200,68,26,0.12)", borderWidth: 1, borderColor: "rgba(200,68,26,0.35)" },
    smallBtnText: { color: "#C8441A", fontSize: 13, fontWeight: "900" },
    followerRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 12, paddingVertical: 9 },
    listCard: { backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, borderColor: border, overflow: "hidden" },
    statStrip: { flexDirection: "row", backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, borderColor: border, paddingVertical: 9 },
    statCell: { flex: 1, alignItems: "center", gap: 1, paddingHorizontal: 4 },
    statDivider: { borderLeftWidth: StyleSheet.hairlineWidth, borderLeftColor: border },
    statValue: { color: text, fontSize: 15, fontWeight: "900" },
    statLabel: { color: muted, fontSize: 10.5, fontWeight: "700" },
    introText: { color: muted, fontSize: 11.5, lineHeight: 16 },
    mutedTag: { color: muted, fontSize: 10, fontWeight: "800" },
    rowValue: { color: text, fontSize: 12, fontWeight: "900" },
    iconActionOn: { backgroundColor: "#C8441A" },
    segment: { flexDirection: "row", padding: 3, borderRadius: 10, backgroundColor: subtle },
    segItem: { flex: 1, height: 30, borderRadius: 8, alignItems: "center", justifyContent: "center" },
    segItemOn: { backgroundColor: cardBg },
    segText: { color: muted, fontSize: 12, fontWeight: "800" },
    segTextOn: { color: text, fontWeight: "900" },
    commissionBox: { gap: 8, marginTop: 8, padding: 10, borderRadius: 10, backgroundColor: bg },
    switchLine: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", minHeight: 34 },
    switchLineText: { color: text, fontSize: 12.5, fontWeight: "700" },
    listDivider: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border },
    avatar: { width: 36, height: 36, borderRadius: 18, backgroundColor: subtle },
    avatarFallback: { alignItems: "center", justifyContent: "center", backgroundColor: subtle },
    avatarText: { color: text, fontSize: 13, fontWeight: "900" },
    fName: { color: text, fontSize: 13, fontWeight: "900", flex: 1 },
    fMeta: { color: muted, fontSize: 12, fontWeight: "700" },
    tierChip: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(200,68,26,0.14)" },
    tierText: { color: "#C8441A", fontSize: 12.5, fontWeight: "900" },
    onlineDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: "#22C55E" },
    iconAction: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: subtle },
    followerActions: { alignItems: "flex-end", gap: 6 },
    actionPill: { minHeight: 38, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 5, paddingHorizontal: 9, borderRadius: 19, backgroundColor: "rgba(200,68,26,0.12)", borderWidth: 1, borderColor: "rgba(200,68,26,0.28)" },
    actionPillText: { color: "#C8441A", fontSize: 13.5, fontWeight: "900" },
    dangerPill: { backgroundColor: isDark ? "rgba(239,68,68,0.14)" : "rgba(239,68,68,0.08)", borderColor: "rgba(239,68,68,0.28)" },
    socialCard: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 12, paddingVertical: 9 },
    socialIcon: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: subtle },
    socialName: { color: text, fontSize: 13, fontWeight: "900", flex: 1 },
    socialHandle: { color: muted, fontSize: 12, fontWeight: "700", marginTop: 1 },
    socialMetric: { color: "#22C55E", fontSize: 13.5, fontWeight: "900", marginTop: 3 },
    statusPill: { paddingHorizontal: 7, paddingVertical: 2, borderRadius: 999 },
    statusText: { fontSize: 12.5, fontWeight: "900" },
    campaignIcon: { width: 38, height: 38, borderRadius: 12, alignItems: "center", justifyContent: "center" },
    sliderCard: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 12, paddingVertical: 9 },
    sliderImage: { width: 60, height: 40, borderRadius: 8, backgroundColor: subtle },
    sliderImageFallback: { width: 60, height: 40, borderRadius: 8, backgroundColor: subtle, alignItems: "center", justifyContent: "center" },
    bannerPicker: { height: 180, borderRadius: 14, overflow: "hidden", backgroundColor: subtle, borderWidth: 1, borderColor: border, alignItems: "center", justifyContent: "center" },
    bannerPickerImage: { width: "100%", height: "100%", resizeMode: "cover" },
    bannerPickerOverlay: { position: "absolute", left: 10, bottom: 10, flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 10, paddingVertical: 7, borderRadius: 10, backgroundColor: "rgba(15,23,42,0.78)" },
    bannerPickerText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
    empty: { alignItems: "center", justifyContent: "center", paddingVertical: 42, gap: 8 },
    emptyText: { color: muted, fontSize: 12, fontWeight: "800" },
    modalRoot: { flex: 1, backgroundColor: bg },
    modalTop: { flexDirection: "row", alignItems: "center", gap: 8, padding: 12, borderBottomWidth: 1, borderBottomColor: border },
    iconBtn: { width: 36, height: 36, borderRadius: 18, alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    modalTitle: { flex: 1, color: text, fontSize: 13.5, fontWeight: "900", textAlign: "center" },
    modalBody: { padding: 12, gap: 12, paddingBottom: 40 },
    modalHint: { color: muted, fontSize: 12, fontWeight: "700", lineHeight: 16 },
    formHeaderCard: { padding: 12, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border, gap: 3 },
    formHeaderTitle: { color: text, fontSize: 13.5, fontWeight: "900" },
    editSocialRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    fieldLabel: { color: text, fontSize: 11.5, fontWeight: "800" },
    fieldInput: { minHeight: 38, borderRadius: 10, paddingHorizontal: 11, backgroundColor: subtle, borderWidth: 1, borderColor: border, color: text, fontSize: 13, fontWeight: "600" },
    textArea: { minHeight: 80, paddingTop: 9, textAlignVertical: "top" },
    twoCol: { gap: 12 },
    choiceRow: { flexDirection: "row", flexWrap: "wrap", gap: 7 },
    choiceChip: { minHeight: 34, borderRadius: 17, alignItems: "center", justifyContent: "center", paddingHorizontal: 16, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    choiceChipActive: { backgroundColor: "#C8441A", borderColor: "#C8441A" },
    choiceText: { color: text, fontSize: 13, fontWeight: "900" },
    primaryBtn: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8, minHeight: 40, borderRadius: 20, backgroundColor: "#C8441A", paddingHorizontal: 12 },
    primaryBtnText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
    errorText: { color: "#EF4444", fontSize: 13, fontWeight: "800" },
    successText: { color: "#22C55E", fontSize: 13, fontWeight: "800" },
  }), { _muted: muted, _text: text });
}
