import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";
import {
  deleteVendorCountry,
  deleteVendorZone,
  saveVendorDeliverySettings,
  saveVendorPolicy,
  saveVendorZone,
  setVendorCountryStatus,
  toggleVendorZone,
  type DeliveryPolicy,
  type DeliveryScope,
  type DeliverySettings,
  type DeliveryZone,
  useVendorDelivery,
} from "../../modules/vendor/delivery";

type Tab = "zones" | "settings" | "policy";

const SCOPES: { key: DeliveryScope; label: string; hint: string }[] = [
  { key: "quartier", label: "Quartier", hint: "Un quartier précis" },
  { key: "commune", label: "Commune", hint: "Une commune d'une ville" },
  { key: "city", label: "Ville", hint: "Toute une ville" },
  { key: "province", label: "Province", hint: "Toute une province" },
  { key: "country", label: "National", hint: "Tout le pays" },
  { key: "international", label: "International", hint: "Hors de vos pays" },
];

const MODES: { key: "shop" | "nouru" | "partner"; label: string }[] = [
  { key: "shop", label: "Par la boutique" },
  { key: "nouru", label: "Par Nouru" },
  { key: "partner", label: "Partenaire" },
];

const EMPTY_DRAFT = {
  id: 0,
  scope: "commune" as DeliveryScope,
  country: "",
  province: "",
  city: "",
  commune: "",
  quartier: "",
  title: "",
  price_type: "fixed" as "fixed" | "free",
  amount: "",
  currency: "USD",
  free_min: "",
  days_min: "1",
  days_max: "2",
  mode: "shop" as "shop" | "nouru" | "partner",
  active: true,
};
type Draft = typeof EMPTY_DRAFT;

function money(amount: number, currency: string) {
  const n = Number(amount) || 0;
  const cur = (currency || "USD").toUpperCase();
  const text = cur === "CDF" ? Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, " ") : n.toFixed(2).replace(/\.00$/, "").replace(".", ",");
  return `${text} ${cur}`;
}

function daysText(min: number | null, max: number | null) {
  if (max === null && min === null) return "Délai par défaut";
  const lo = min ?? max ?? 0;
  const hi = max ?? lo;
  if (hi <= 0) return "Le jour même";
  if (lo === hi) return `${hi} jour${hi > 1 ? "s" : ""}`;
  return `${lo}–${hi} jours`;
}

function zonePlace(z: DeliveryZone) {
  if (z.scope === "international") return "Reste du monde";
  if (z.scope === "country") return `Tout le pays · ${z.country}`;
  const parts = [z.quartier, z.commune, z.city, z.province].filter(Boolean);
  return parts.length ? parts.join(" · ") : z.country;
}

function scopeLabel(scope: string) {
  return SCOPES.find((s) => s.key === scope)?.label ?? scope;
}

export default function DeliveryScreen() {
  const { mode } = useTheme();
  const { sessionId } = useAuth();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [tab, setTab] = useState<Tab>("zones");
  const { data, loading, refreshing, error, boutiqueId, refresh } = useVendorDelivery(15000);
  const delivery = data?.delivery;
  const zones: DeliveryZone[] = delivery?.zones ?? [];
  const settings: DeliverySettings = delivery?.settings ?? { delivery_enabled: true, pickup_enabled: true, prep_days_min: 0, prep_days_max: 0, free_shipping_min: null, free_shipping_currency: "USD" };
  const opts = { sessionId, boutiqueId };

  const [editorOpen, setEditorOpen] = useState(false);
  const [draft, setDraft] = useState<Draft>(EMPTY_DRAFT);
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);

  const [setForm, setSetForm] = useState<{ delivery_enabled: boolean; pickup_enabled: boolean; prep_days_min: number; prep_days_max: number; free_min: string; currency: string } | null>(null);
  const [savingSettings, setSavingSettings] = useState(false);
  const [notice, setNotice] = useState<string | null>(null);

  const [policyEditor, setPolicyEditor] = useState<DeliveryPolicy | null>(null);
  const [policyDraft, setPolicyDraft] = useState({ title: "", description: "", type: "delivery", active: true });
  const [savingPolicy, setSavingPolicy] = useState(false);

  const countries = delivery?.countries ?? [];
  const grouped = useMemo(() => {
    const map = new Map<string, DeliveryZone[]>();
    for (const z of zones) {
      const key = z.scope === "international" ? "International" : z.country || "—";
      map.set(key, [...(map.get(key) ?? []), z]);
    }
    return Array.from(map.entries());
  }, [zones]);

  const defaultCountry = countries.find((c: any) => c.name && c.name.toLowerCase() !== "international")?.name ?? "";

  const openEditor = (zone?: DeliveryZone) => {
    setFormError(null);
    if (zone) {
      setDraft({
        id: zone.id,
        scope: zone.scope,
        country: zone.country,
        province: zone.province,
        city: zone.city,
        commune: zone.commune,
        quartier: zone.quartier,
        title: zone.title,
        price_type: zone.price_type,
        amount: zone.price_type === "free" ? "" : String(zone.amount),
        currency: zone.currency === "CDF" ? "CDF" : "USD",
        free_min: zone.free_min ? String(zone.free_min) : "",
        days_min: zone.days_min !== null ? String(zone.days_min) : "",
        days_max: zone.days_max !== null ? String(zone.days_max) : "",
        mode: zone.mode,
        active: zone.active,
      });
    } else {
      setDraft({ ...EMPTY_DRAFT, country: defaultCountry });
    }
    setEditorOpen(true);
  };

  const patch = (p: Partial<Draft>) => setDraft((d) => ({ ...d, ...p }));

  const needs = {
    country: draft.scope !== "international",
    province: draft.scope === "province",
    city: ["city", "commune", "quartier"].includes(draft.scope),
    commune: ["commune", "quartier"].includes(draft.scope),
    quartier: draft.scope === "quartier",
  };

  const submitZone = async () => {
    if (!sessionId) return;
    setFormError(null);
    if (needs.country && !draft.country.trim()) return setFormError("Indiquez le pays.");
    if (needs.province && !draft.province.trim()) return setFormError("Indiquez la province.");
    if (needs.city && !draft.city.trim()) return setFormError("Indiquez la ville.");
    if (needs.commune && !draft.commune.trim()) return setFormError("Indiquez la commune.");
    if (needs.quartier && !draft.quartier.trim()) return setFormError("Indiquez le quartier.");
    const amount = Number(String(draft.amount).replace(",", "."));
    if (draft.price_type === "fixed" && (!Number.isFinite(amount) || amount <= 0)) return setFormError("Indiquez le prix, ou choisissez « Gratuite ».");
    const dMin = draft.days_min.trim() === "" ? null : Math.max(0, parseInt(draft.days_min, 10) || 0);
    const dMax = draft.days_max.trim() === "" ? null : Math.max(0, parseInt(draft.days_max, 10) || 0);
    if (dMin !== null && dMax !== null && dMax < dMin) return setFormError("Le délai maximum doit être supérieur au minimum.");
    const freeMin = draft.free_min.trim() === "" ? null : Number(draft.free_min.replace(",", "."));
    setSaving(true);
    try {
      const res = await saveVendorZone(
        {
          id: draft.id || undefined,
          scope: draft.scope,
          country: needs.country ? draft.country.trim() : "International",
          province: needs.province ? draft.province.trim() : "",
          city: needs.city ? draft.city.trim() : "",
          commune: needs.commune ? draft.commune.trim() : "",
          quartier: needs.quartier ? draft.quartier.trim() : "",
          title: draft.title.trim(),
          price_type: draft.price_type,
          amount: draft.price_type === "fixed" ? amount : 0,
          currency: draft.currency,
          free_min: draft.price_type === "fixed" && freeMin && freeMin > 0 ? freeMin : null,
          days_min: dMin,
          days_max: dMax,
          mode: draft.mode,
          active: draft.active,
        },
        opts
      );
      if (!res.ok) return setFormError(res.error);
      if (!res.data?.success) return setFormError(res.data?.error ?? "Enregistrement impossible.");
      setEditorOpen(false);
      setNotice(draft.id ? "Zone mise à jour." : "Zone ajoutée.");
      await refresh();
    } finally {
      setSaving(false);
    }
  };

  const confirmDeleteZone = () => {
    Alert.alert("Supprimer cette zone ?", "Les clients de cette zone ne pourront plus se faire livrer par votre boutique.", [
      { text: "Annuler", style: "cancel" },
      {
        text: "Supprimer",
        style: "destructive",
        onPress: async () => {
          if (!sessionId || !draft.id) return;
          setSaving(true);
          const res = await deleteVendorZone(draft.id, opts);
          setSaving(false);
          if (res.ok && res.data?.success) {
            setEditorOpen(false);
            setNotice("Zone supprimée.");
            await refresh();
          } else setFormError(res.ok ? res.data?.error ?? "Suppression impossible." : res.error);
        },
      },
    ]);
  };

  const toggleZone = async (zone: DeliveryZone, value: boolean) => {
    if (!sessionId) return;
    const res = await toggleVendorZone(zone.id, value, opts);
    if (!res.ok || !res.data?.success) setNotice(res.ok ? res.data?.error ?? "Changement impossible." : res.error);
    await refresh();
  };

  const form = setForm ?? {
    delivery_enabled: settings.delivery_enabled,
    pickup_enabled: settings.pickup_enabled,
    prep_days_min: settings.prep_days_min,
    prep_days_max: settings.prep_days_max,
    free_min: settings.free_shipping_min ? String(settings.free_shipping_min) : "",
    currency: settings.free_shipping_currency === "CDF" ? "CDF" : "USD",
  };
  const patchSettings = (p: Partial<typeof form>) => setSetForm({ ...form, ...p });

  const submitSettings = async () => {
    if (!sessionId) return;
    setSavingSettings(true);
    const freeMin = form.free_min.trim() === "" ? null : Number(form.free_min.replace(",", "."));
    const res = await saveVendorDeliverySettings(
      {
        delivery_enabled: form.delivery_enabled,
        pickup_enabled: form.pickup_enabled,
        prep_days_min: form.prep_days_min,
        prep_days_max: Math.max(form.prep_days_min, form.prep_days_max),
        free_shipping_min: freeMin && freeMin > 0 ? freeMin : null,
        free_shipping_currency: form.currency,
      },
      opts
    );
    setSavingSettings(false);
    if (res.ok && res.data?.success) {
      setSetForm(null);
      setNotice("Réglages enregistrés.");
      await refresh();
    } else setNotice(res.ok ? res.data?.error ?? "Enregistrement impossible." : res.error);
  };

  const openPolicy = (policy?: DeliveryPolicy) => {
    setPolicyEditor(policy ?? { id: 0, title: "", description: "", type: "delivery", active: true });
    setPolicyDraft({ title: policy?.title ?? "", description: policy?.description ?? "", type: policy?.type ?? "delivery", active: policy?.active ?? true });
  };
  const submitPolicy = async () => {
    if (!sessionId || !policyDraft.title.trim() || !policyDraft.description.trim()) return;
    setSavingPolicy(true);
    try {
      const res = await saveVendorPolicy(
        { policy_id: policyEditor?.id || undefined, policy_type: policyDraft.type, title: policyDraft.title.trim(), description: policyDraft.description.trim(), is_active: policyDraft.active },
        opts
      );
      if (res.ok && res.data?.success) {
        setPolicyEditor(null);
        await refresh();
      }
    } finally {
      setSavingPolicy(false);
    }
  };

  const toggleCountry = async (country: any) => {
    if (!sessionId) return;
    const res = await setVendorCountryStatus(Number(country.id), !country.active, opts);
    if (!res.ok || !res.data?.success) setNotice(res.ok ? res.data?.error ?? "Statut impossible." : res.error);
    await refresh();
  };
  const removeCountry = (country: any) => {
    Alert.alert("Retirer ce pays", "Ses villes, communes et zones seront aussi supprimées.", [
      { text: "Annuler", style: "cancel" },
      {
        text: "Retirer",
        style: "destructive",
        onPress: async () => {
          if (!sessionId) return;
          const res = await deleteVendorCountry(Number(country.id), opts);
          if (!res.ok || !res.data?.success) setNotice(res.ok ? res.data?.error ?? "Suppression impossible." : res.error);
          await refresh();
        },
      },
    ]);
  };

  const activeZones = zones.filter((z) => z.active).length;
  const coveredCountries = new Set(zones.filter((z) => z.active && z.scope !== "international").map((z) => z.country)).size;
  const hasInternational = zones.some((z) => z.active && z.scope === "international");

  return (
    <View style={styles.wrap}>
      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor="#C8441A" />}
      >
        <View style={styles.summary}>
          <Text style={styles.summaryTitle}>Livraison</Text>
          <Text style={styles.summarySub}>Définissez où vous livrez, à quel prix et en combien de temps. Vos clients voient le tarif exact avant de payer.</Text>
          <View style={styles.statsRow}>
            <Stat styles={styles} value={String(activeZones)} label="Zones actives" />
            <View style={styles.statSep} />
            <Stat styles={styles} value={String(coveredCountries)} label="Pays livrés" />
            <View style={styles.statSep} />
            <Stat styles={styles} value={settings.free_shipping_min ? money(settings.free_shipping_min, settings.free_shipping_currency) : "—"} label="Offerte dès" />
          </View>
        </View>

        <View style={styles.tabs}>
          {([["zones", "Zones"], ["settings", "Réglages"], ["policy", "Politiques"]] as [Tab, string][]).map(([key, label]) => (
            <Pressable key={key} accessibilityRole="tab" accessibilityState={{ selected: tab === key }} onPress={() => setTab(key)} style={[styles.tab, tab === key && styles.tabActive]}>
              <Text style={[styles.tabText, tab === key && styles.tabTextActive]}>{label}</Text>
            </Pressable>
          ))}
        </View>

        {notice ? (
          <Pressable onPress={() => setNotice(null)} style={styles.notice}>
            <Text style={styles.noticeText}>{notice}</Text>
          </Pressable>
        ) : null}
        {error && !delivery ? <Text style={styles.errorText}>{error}</Text> : null}
        {loading && !delivery ? <ActivityIndicator color="#C8441A" style={{ marginVertical: 30 }} /> : null}

        {tab === "zones" && delivery ? (
          <>
            <Pressable accessibilityRole="button" onPress={() => openEditor()} style={styles.primaryBtn}>
              <Ionicons name="add" size={22} color="#FFFFFF" />
              <Text style={styles.primaryBtnText}>Ajouter une zone de livraison</Text>
            </Pressable>

            {!hasInternational && zones.length > 0 ? (
              <View style={styles.tip}>
                <Text style={styles.tipText}>Vous ne livrez pas à l'international : les clients hors de vos pays verront « Cette boutique ne livre pas à cette adresse ».</Text>
              </View>
            ) : null}

            {zones.length === 0 ? (
              <View style={styles.empty}>
                <Text style={styles.emptyTitle}>Aucune zone pour le moment</Text>
                <Text style={styles.emptyText}>Ajoutez par exemple « Gombe — 5 USD — 1 à 2 jours », puis « Kinshasa », « National » ou « International ». La zone la plus précise s'applique automatiquement.</Text>
              </View>
            ) : null}

            {grouped.map(([country, list]) => (
              <View key={country} style={{ gap: 10 }}>
                <Text style={styles.groupTitle}>{country}</Text>
                {list.map((z, __k) => (
                  <Pressable key={`${z.id}-${__k}`} accessibilityRole="button" onPress={() => openEditor(z)} style={[styles.zoneCard, !z.active && { opacity: 0.55 }]}>
                    <View style={styles.zoneTop}>
                      <View style={{ flex: 1, gap: 4 }}>
                        <View style={styles.badgeRow}>
                          <View style={styles.badge}><Text style={styles.badgeText}>{scopeLabel(z.scope)}</Text></View>
                          {z.title ? <View style={styles.badgeSoft}><Text style={styles.badgeSoftText}>{z.title}</Text></View> : null}
                        </View>
                        <Text style={styles.zoneName} numberOfLines={2}>{zonePlace(z)}</Text>
                      </View>
                      <Switch value={z.active} onValueChange={(v) => void toggleZone(z, v)} trackColor={{ false: isDark ? "#3A3A3A" : "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
                    </View>
                    <View style={styles.zoneBottom}>
                      <Text style={styles.zonePrice}>{z.price_type === "free" ? "Gratuite" : money(z.amount, z.currency)}</Text>
                      <Text style={styles.zoneMeta}>{daysText(z.days_min, z.days_max)}</Text>
                    </View>
                    <Text style={styles.zoneMeta}>
                      {[
                        z.free_min ? `Offerte dès ${money(z.free_min, z.currency)}` : "",
                        MODES.find((m) => m.key === z.mode)?.label ?? "",
                      ].filter(Boolean).join(" · ")}
                    </Text>
                  </Pressable>
                ))}
              </View>
            ))}

            {countries.length > 0 ? (
              <View style={{ gap: 10 }}>
                <Text style={styles.groupTitle}>Pays couverts</Text>
                {countries.map((c: any, __k) => (
                  <View key={`${c.id}-${__k}`} style={styles.countryRow}>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.zoneName}>{c.name}</Text>
                      <Text style={styles.zoneMeta}>{c.active ? "Actif" : "Désactivé : ses zones sont ignorées"}</Text>
                    </View>
                    <Switch value={c.active !== false} onValueChange={() => void toggleCountry(c)} trackColor={{ false: isDark ? "#3A3A3A" : "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
                    <Pressable accessibilityRole="button" accessibilityLabel="Retirer ce pays" onPress={() => removeCountry(c)} style={styles.iconBtn} hitSlop={6}>
                      <Ionicons name="trash-outline" size={20} color={styles._muted} />
                    </Pressable>
                  </View>
                ))}
              </View>
            ) : null}
          </>
        ) : null}

        {tab === "settings" && delivery ? (
          <View style={{ gap: 12 }}>
            <ToggleRow styles={styles} isDark={isDark} title="Livraison à domicile" hint="Désactivez pour suspendre toutes les livraisons de la boutique." value={form.delivery_enabled} onChange={(v) => patchSettings({ delivery_enabled: v })} />
            <ToggleRow styles={styles} isDark={isDark} title="Retrait en boutique" hint="Le client retire sa commande payée avec un QR code." value={form.pickup_enabled} onChange={(v) => patchSettings({ pickup_enabled: v })} />

            <View style={styles.card}>
              <Text style={styles.cardTitle}>Préparation de la commande</Text>
              <Text style={styles.hint}>Ce délai s'ajoute au trajet pour calculer la date de livraison annoncée au client.</Text>
              <View style={styles.stepRow}>
                <Stepper styles={styles} label="Minimum" value={form.prep_days_min} onChange={(v) => patchSettings({ prep_days_min: v, prep_days_max: Math.max(v, form.prep_days_max) })} />
                <Stepper styles={styles} label="Maximum" value={form.prep_days_max} onChange={(v) => patchSettings({ prep_days_max: Math.max(v, form.prep_days_min) })} />
              </View>
            </View>

            <View style={styles.card}>
              <Text style={styles.cardTitle}>Livraison offerte dès</Text>
              <Text style={styles.hint}>Montant d'achat dans votre boutique à partir duquel la livraison devient gratuite, partout. Une zone peut avoir son propre seuil.</Text>
              <View style={styles.inlineRow}>
                <TextInput value={form.free_min} onChangeText={(v) => patchSettings({ free_min: v })} keyboardType="decimal-pad" placeholder="Aucun seuil" placeholderTextColor={styles._muted} style={[styles.input, { flex: 1 }]} />
                <CurrencyChips styles={styles} value={form.currency} onChange={(v) => patchSettings({ currency: v })} />
              </View>
            </View>

            <Pressable accessibilityRole="button" onPress={submitSettings} disabled={savingSettings} style={styles.primaryBtn}>
              {savingSettings ? <ActivityIndicator color="#FFFFFF" /> : <Text style={styles.primaryBtnText}>Enregistrer les réglages</Text>}
            </Pressable>
          </View>
        ) : null}

        {tab === "policy" && delivery ? (
          <View style={{ gap: 12 }}>
            {delivery.policies.map((policy, __k) => (
              <Pressable key={`${policy.id}-${__k}`} accessibilityRole="button" style={styles.card} onPress={() => openPolicy(policy)}>
                <View style={styles.zoneTop}>
                  <Text style={[styles.cardTitle, { flex: 1 }]}>{policy.title}</Text>
                  <Text style={styles.zoneMeta}>{policy.active ? "Active" : "Inactive"}</Text>
                </View>
                <Text style={styles.hint}>{policy.description}</Text>
              </Pressable>
            ))}
            {delivery.policies.length === 0 ? (
              <View style={styles.empty}>
                <Text style={styles.emptyTitle}>Aucune politique</Text>
                <Text style={styles.emptyText}>Retours, délais, conditions : rassurez vos clients.</Text>
              </View>
            ) : null}
            <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={() => openPolicy()}>
              <Ionicons name="add" size={22} color="#FFFFFF" />
              <Text style={styles.primaryBtnText}>Ajouter une politique</Text>
            </Pressable>
          </View>
        ) : null}
      </ScrollView>

      {/* Éditeur de zone */}
      <Modal visible={editorOpen} animationType="slide" onRequestClose={() => setEditorOpen(false)}>
        <SafeAreaView style={styles.modalRoot} edges={["top", "bottom"]}>
          <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === "ios" ? "padding" : undefined}>
            <View style={styles.modalTop}>
              <Pressable accessibilityRole="button" accessibilityLabel="Fermer" style={styles.iconBtn} onPress={() => setEditorOpen(false)} hitSlop={8}>
                <Ionicons name="close" size={24} color={styles._text} />
              </Pressable>
              <Text style={styles.modalTitle}>{draft.id ? "Modifier la zone" : "Nouvelle zone"}</Text>
              <View style={{ width: 44 }} />
            </View>
            <ScrollView contentContainerStyle={styles.modalBody} keyboardShouldPersistTaps="handled">
              <Text style={styles.label}>Type de zone</Text>
              <View style={styles.chipWrap}>
                {SCOPES.map((s) => (
                  <Chip key={s.key} styles={styles} label={s.label} active={draft.scope === s.key} onPress={() => patch({ scope: s.key })} />
                ))}
              </View>
              <Text style={styles.hint}>{SCOPES.find((s) => s.key === draft.scope)?.hint}. La zone la plus précise s'applique en priorité.</Text>

              {needs.country ? (
                <>
                  <Text style={styles.label}>Pays</Text>
                  {countries.filter((c: any) => c.name && c.name.toLowerCase() !== "international").length > 0 ? (
                    <View style={styles.chipWrap}>
                      {countries.filter((c: any) => c.name && c.name.toLowerCase() !== "international").map((c: any, __k) => (
                        <Chip key={`${c.id}-${__k}`} styles={styles} label={c.name} active={draft.country.toLowerCase() === String(c.name).toLowerCase()} onPress={() => patch({ country: c.name })} />
                      ))}
                    </View>
                  ) : null}
                  <TextInput value={draft.country} onChangeText={(v) => patch({ country: v })} placeholder="Ex. RDC" placeholderTextColor={styles._muted} style={styles.input} />
                </>
              ) : null}
              {needs.province ? (
                <>
                  <Text style={styles.label}>Province</Text>
                  <TextInput value={draft.province} onChangeText={(v) => patch({ province: v })} placeholder="Ex. Kongo Central" placeholderTextColor={styles._muted} style={styles.input} />
                </>
              ) : null}
              {needs.city ? (
                <>
                  <Text style={styles.label}>Ville</Text>
                  <TextInput value={draft.city} onChangeText={(v) => patch({ city: v })} placeholder="Ex. Kinshasa" placeholderTextColor={styles._muted} style={styles.input} />
                </>
              ) : null}
              {needs.commune ? (
                <>
                  <Text style={styles.label}>Commune</Text>
                  <TextInput value={draft.commune} onChangeText={(v) => patch({ commune: v })} placeholder="Ex. Gombe" placeholderTextColor={styles._muted} style={styles.input} />
                </>
              ) : null}
              {needs.quartier ? (
                <>
                  <Text style={styles.label}>Quartier</Text>
                  <TextInput value={draft.quartier} onChangeText={(v) => patch({ quartier: v })} placeholder="Ex. Socimat" placeholderTextColor={styles._muted} style={styles.input} />
                </>
              ) : null}

              <Text style={styles.label}>Prix de la livraison</Text>
              <View style={styles.chipWrap}>
                <Chip styles={styles} label="Prix fixe" active={draft.price_type === "fixed"} onPress={() => patch({ price_type: "fixed" })} />
                <Chip styles={styles} label="Gratuite" active={draft.price_type === "free"} onPress={() => patch({ price_type: "free" })} />
              </View>
              {draft.price_type === "fixed" ? (
                <>
                  <View style={styles.inlineRow}>
                    <TextInput value={draft.amount} onChangeText={(v) => patch({ amount: v })} keyboardType="decimal-pad" placeholder="Montant" placeholderTextColor={styles._muted} style={[styles.input, { flex: 1 }]} />
                    <CurrencyChips styles={styles} value={draft.currency} onChange={(v) => patch({ currency: v })} />
                  </View>
                  <Text style={styles.label}>Offerte dès (optionnel)</Text>
                  <TextInput value={draft.free_min} onChangeText={(v) => patch({ free_min: v })} keyboardType="decimal-pad" placeholder={`Montant d'achat en ${draft.currency}`} placeholderTextColor={styles._muted} style={styles.input} />
                </>
              ) : null}

              <Text style={styles.label}>Délai de livraison (jours)</Text>
              <View style={styles.stepRow}>
                <Stepper styles={styles} label="Minimum" value={draft.days_min === "" ? 0 : parseInt(draft.days_min, 10) || 0} onChange={(v) => patch({ days_min: String(v), days_max: String(Math.max(v, parseInt(draft.days_max, 10) || 0)) })} />
                <Stepper styles={styles} label="Maximum" value={draft.days_max === "" ? 0 : parseInt(draft.days_max, 10) || 0} onChange={(v) => patch({ days_max: String(Math.max(v, parseInt(draft.days_min, 10) || 0)) })} />
              </View>
              <Text style={styles.hint}>Le client verra une date estimée, par exemple « mar. 14 oct. – jeu. 16 oct. ».</Text>

              <Text style={styles.label}>Qui livre ?</Text>
              <View style={styles.chipWrap}>
                {MODES.map((m) => (
                  <Chip key={m.key} styles={styles} label={m.label} active={draft.mode === m.key} onPress={() => patch({ mode: m.key })} />
                ))}
              </View>

              <Text style={styles.label}>Intitulé (optionnel)</Text>
              <TextInput value={draft.title} onChangeText={(v) => patch({ title: v })} placeholder="Ex. Express, Standard" placeholderTextColor={styles._muted} style={styles.input} />
              <Text style={styles.hint}>Utile pour proposer deux offres sur la même zone (Standard et Express).</Text>

              <ToggleRow styles={styles} isDark={isDark} title="Zone active" hint="Désactivée, elle n'est plus proposée aux clients." value={draft.active} onChange={(v) => patch({ active: v })} />

              {formError ? <Text style={styles.errorText}>{formError}</Text> : null}
              <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={submitZone} disabled={saving}>
                {saving ? <ActivityIndicator color="#FFFFFF" /> : <Text style={styles.primaryBtnText}>Enregistrer la zone</Text>}
              </Pressable>
              {draft.id ? (
                <Pressable accessibilityRole="button" style={styles.dangerBtn} onPress={confirmDeleteZone} disabled={saving}>
                  <Text style={styles.dangerText}>Supprimer cette zone</Text>
                </Pressable>
              ) : null}
            </ScrollView>
          </KeyboardAvoidingView>
        </SafeAreaView>
      </Modal>

      {/* Éditeur de politique */}
      <Modal visible={!!policyEditor} animationType="slide" onRequestClose={() => setPolicyEditor(null)}>
        <SafeAreaView style={styles.modalRoot} edges={["top", "bottom"]}>
          <View style={styles.modalTop}>
            <Pressable accessibilityRole="button" accessibilityLabel="Fermer" style={styles.iconBtn} onPress={() => setPolicyEditor(null)} hitSlop={8}>
              <Ionicons name="close" size={24} color={styles._text} />
            </Pressable>
            <Text style={styles.modalTitle}>{policyEditor?.id ? "Modifier la politique" : "Nouvelle politique"}</Text>
            <View style={{ width: 44 }} />
          </View>
          <ScrollView contentContainerStyle={styles.modalBody} keyboardShouldPersistTaps="handled">
            <Text style={styles.label}>Type</Text>
            <TextInput value={policyDraft.type} onChangeText={(v) => setPolicyDraft((p) => ({ ...p, type: v }))} style={styles.input} placeholderTextColor={styles._muted} />
            <Text style={styles.label}>Titre</Text>
            <TextInput value={policyDraft.title} onChangeText={(v) => setPolicyDraft((p) => ({ ...p, title: v }))} style={styles.input} placeholderTextColor={styles._muted} />
            <Text style={styles.label}>Description</Text>
            <TextInput value={policyDraft.description} onChangeText={(v) => setPolicyDraft((p) => ({ ...p, description: v }))} multiline style={[styles.input, { minHeight: 120, textAlignVertical: "top", paddingTop: 12 }]} placeholderTextColor={styles._muted} />
            <ToggleRow styles={styles} isDark={isDark} title="Active" hint="Visible par les clients de la boutique." value={policyDraft.active} onChange={(v) => setPolicyDraft((p) => ({ ...p, active: v }))} />
            <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={submitPolicy} disabled={savingPolicy}>
              {savingPolicy ? <ActivityIndicator color="#FFFFFF" /> : <Text style={styles.primaryBtnText}>Enregistrer</Text>}
            </Pressable>
          </ScrollView>
        </SafeAreaView>
      </Modal>
    </View>
  );
}

type S = ReturnType<typeof makeStyles>;

function Stat({ styles, value, label }: { styles: S; value: string; label: string }) {
  return (
    <View style={{ flex: 1, alignItems: "center", gap: 2 }}>
      <Text style={styles.statValue} numberOfLines={1}>{value}</Text>
      <Text style={styles.statLabel}>{label}</Text>
    </View>
  );
}

function Chip({ styles, label, active, onPress }: { styles: S; label: string; active: boolean; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="button" accessibilityState={{ selected: active }} onPress={onPress} style={[styles.chip, active && styles.chipActive]}>
      <Text style={[styles.chipText, active && styles.chipTextActive]}>{label}</Text>
    </Pressable>
  );
}

function CurrencyChips({ styles, value, onChange }: { styles: S; value: string; onChange: (v: string) => void }) {
  return (
    <View style={{ flexDirection: "row", gap: 8 }}>
      {["USD", "CDF"].map((c) => (
        <Chip key={c} styles={styles} label={c} active={value === c} onPress={() => onChange(c)} />
      ))}
    </View>
  );
}

function Stepper({ styles, label, value, onChange }: { styles: S; label: string; value: number; onChange: (v: number) => void }) {
  return (
    <View style={styles.stepper}>
      <Text style={styles.stepLabel}>{label}</Text>
      <View style={styles.stepControls}>
        <Pressable accessibilityRole="button" accessibilityLabel={`Moins ${label}`} onPress={() => onChange(Math.max(0, value - 1))} style={styles.stepBtn} hitSlop={6}>
          <Text style={styles.stepBtnText}>−</Text>
        </Pressable>
        <Text style={styles.stepValue}>{value}</Text>
        <Pressable accessibilityRole="button" accessibilityLabel={`Plus ${label}`} onPress={() => onChange(Math.min(120, value + 1))} style={styles.stepBtn} hitSlop={6}>
          <Text style={styles.stepBtnText}>+</Text>
        </Pressable>
      </View>
    </View>
  );
}

function ToggleRow({ styles, isDark, title, hint, value, onChange }: { styles: S; isDark: boolean; title: string; hint: string; value: boolean; onChange: (v: boolean) => void }) {
  return (
    <View style={styles.toggleRow}>
      <View style={{ flex: 1, gap: 2 }}>
        <Text style={styles.cardTitle}>{title}</Text>
        <Text style={styles.hint}>{hint}</Text>
      </View>
      <Switch value={value} onValueChange={onChange} trackColor={{ false: isDark ? "#3A3A3A" : "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0A0A0A" : "#FFFFFF";
  const card = isDark ? "#161616" : "#F6F6F6";
  const border = isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)";
  const text = isDark ? "#FAFAFA" : "#141414";
  const muted = isDark ? "#A3A3A3" : "#6B6B6B";
  const accent = "#C8441A";
  const ink = isDark ? "#FAFAFA" : "#141414";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  const sheet = StyleSheet.create({
    wrap: { flex: 1, backgroundColor: bg },
    scroll: { padding: 12, paddingBottom: 120, gap: 10 },
    summary: { backgroundColor: card, borderRadius: 14, padding: 12, gap: 8, borderWidth: 1, borderColor: border },
    summaryTitle: { color: text, fontSize: 17, fontWeight: "900", letterSpacing: -0.4 },
    summarySub: { color: muted, fontSize: 12, lineHeight: 17 },
    statsRow: { flexDirection: "row", alignItems: "center", marginTop: 10 },
    statValue: { color: text, fontSize: 14, fontWeight: "900" },
    statLabel: { color: muted, fontSize: 12 },
    statSep: { width: 1, height: 34, backgroundColor: border },
    tabs: { flexDirection: "row", backgroundColor: card, borderRadius: 14, padding: 4, borderWidth: 1, borderColor: border },
    tab: { flex: 1, height: 40, borderRadius: 12, alignItems: "center", justifyContent: "center" },
    tabActive: { backgroundColor: ink },
    tabText: { color: muted, fontSize: 12, fontWeight: "800" },
    tabTextActive: { color: onInk },
    primaryBtn: { height: 40, borderRadius: 14, backgroundColor: accent, flexDirection: "row", gap: 8, alignItems: "center", justifyContent: "center" },
    primaryBtnText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
    dangerBtn: { height: 40, borderRadius: 14, borderWidth: 1, borderColor: "#B91C1C", alignItems: "center", justifyContent: "center" },
    dangerText: { color: "#B91C1C", fontSize: 13, fontWeight: "800" },
    notice: { backgroundColor: card, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border },
    noticeText: { color: text, fontSize: 13, fontWeight: "700" },
    errorText: { color: "#B91C1C", fontSize: 13, fontWeight: "700" },
    tip: { backgroundColor: card, borderRadius: 14, padding: 12, borderLeftWidth: 3, borderLeftColor: accent },
    tipText: { color: muted, fontSize: 11.5, lineHeight: 17 },
    empty: { backgroundColor: card, borderRadius: 14, padding: 20, gap: 6, borderWidth: 1, borderColor: border },
    emptyTitle: { color: text, fontSize: 14, fontWeight: "900" },
    emptyText: { color: muted, fontSize: 12, lineHeight: 17 },
    groupTitle: { color: text, fontSize: 14, fontWeight: "900", marginTop: 4 },
    zoneCard: { backgroundColor: card, borderRadius: 14, padding: 12, gap: 10, borderWidth: 1, borderColor: border },
    zoneTop: { flexDirection: "row", alignItems: "center", gap: 10 },
    zoneBottom: { flexDirection: "row", alignItems: "baseline", justifyContent: "space-between" },
    badgeRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    badge: { backgroundColor: ink, borderRadius: 8, paddingHorizontal: 9, paddingVertical: 4 },
    badgeText: { color: onInk, fontSize: 11.5, fontWeight: "900" },
    badgeSoft: { backgroundColor: "rgba(200,68,26,0.14)", borderRadius: 8, paddingHorizontal: 9, paddingVertical: 4 },
    badgeSoftText: { color: accent, fontSize: 11.5, fontWeight: "900" },
    zoneName: { color: text, fontSize: 14, fontWeight: "800" },
    zonePrice: { color: text, fontSize: 17, fontWeight: "900", letterSpacing: -0.4 },
    zoneMeta: { color: muted, fontSize: 11.5 },
    countryRow: { flexDirection: "row", alignItems: "center", gap: 10, backgroundColor: card, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border },
    iconBtn: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center" },
    card: { backgroundColor: card, borderRadius: 14, padding: 12, gap: 10, borderWidth: 1, borderColor: border },
    cardTitle: { color: text, fontSize: 14, fontWeight: "800" },
    hint: { color: muted, fontSize: 11.5, lineHeight: 17 },
    toggleRow: { flexDirection: "row", alignItems: "center", gap: 12, backgroundColor: card, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border },
    modalRoot: { flex: 1, backgroundColor: bg },
    modalTop: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 10, height: 40, borderBottomWidth: 1, borderBottomColor: border },
    modalTitle: { color: text, fontSize: 14, fontWeight: "900" },
    modalBody: { padding: 12, paddingBottom: 60, gap: 12 },
    label: { color: text, fontSize: 13, fontWeight: "800", marginTop: 6 },
    input: { height: 40, borderRadius: 14, backgroundColor: card, borderWidth: 1, borderColor: border, paddingHorizontal: 16, color: text, fontSize: 14 },
    inlineRow: { flexDirection: "row", alignItems: "center", gap: 10 },
    chipWrap: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
    chip: { height: 34, paddingHorizontal: 16, borderRadius: 17, borderWidth: 1, borderColor: border, backgroundColor: card, alignItems: "center", justifyContent: "center" },
    chipActive: { backgroundColor: ink, borderColor: ink },
    chipText: { color: text, fontSize: 13, fontWeight: "800" },
    chipTextActive: { color: onInk },
    stepRow: { flexDirection: "row", gap: 12 },
    stepper: { flex: 1, backgroundColor: card, borderRadius: 14, padding: 12, gap: 8, borderWidth: 1, borderColor: border },
    stepLabel: { color: muted, fontSize: 12.5, fontWeight: "700" },
    stepControls: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    stepBtn: { width: 34, height: 34, borderRadius: 17, backgroundColor: bg, borderWidth: 1, borderColor: border, alignItems: "center", justifyContent: "center" },
    stepBtnText: { color: text, fontSize: 19, fontWeight: "700", marginTop: -2 },
    stepValue: { color: text, fontSize: 17, fontWeight: "900" },
  });
  return Object.assign(sheet, { _text: text, _muted: muted });
}
