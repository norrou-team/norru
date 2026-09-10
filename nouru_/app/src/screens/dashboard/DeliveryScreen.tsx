import React, { useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import {
  ActivityIndicator,
  Alert,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from "react-native";

import { useTheme } from "../../context/ThemeContext";
import {
  deleteVendorCountry,
  saveVendorCity,
  saveVendorCommune,
  saveVendorCountry,
  saveVendorPolicy,
  saveVendorShippingRule,
  setVendorCountryStatus,
  type DeliveryPolicy,
  useVendorDelivery,
} from "../../modules/vendor/delivery";
import { useAuth } from "../../auth/AuthContext";

type Tab = "zones" | "countries" | "rates" | "policy";
type DeliveryEditor = "country" | "city" | "commune" | "rule" | null;

const TABS: { key: Tab; label: string; icon: keyof typeof Ionicons.glyphMap }[] = [
  { key: "zones", label: "Zone", icon: "map" },
  { key: "countries", label: "Pays", icon: "flag" },
  { key: "rates", label: "Frais", icon: "cash" },
  { key: "policy", label: "Politique", icon: "document-text" },
];

export default function DeliveryScreen() {
  const { mode } = useTheme();
  const { sessionId } = useAuth();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [tab, setTab] = useState<Tab>("zones");
  const [search, setSearch] = useState("");
  const { data, loading, refreshing, error, fromCache, boutiqueId, refresh } = useVendorDelivery(9000);
  const delivery = data?.delivery;

  const [policyEditor, setPolicyEditor] = useState<DeliveryPolicy | null>(null);
  const [policyDraft, setPolicyDraft] = useState({ title: "", description: "", type: "delivery", active: true });
  const [savingPolicy, setSavingPolicy] = useState(false);
  const [deliveryEditor, setDeliveryEditor] = useState<DeliveryEditor>(null);
  const [deliveryDraft, setDeliveryDraft] = useState({
    country_code: "",
    country_name: "",
    country_id: 0,
    city_id: 0,
    city_name: "",
    commune_name: "",
    rule_type: "fixed" as "fixed" | "zone" | "weight",
    amount: "",
    currency: "XAF",
    weight_min: "",
    weight_max: "",
    price_per_kg: "",
    free_shipping_min: "",
    is_active: true,
  });
  const [savingDelivery, setSavingDelivery] = useState(false);
  const [deliveryError, setDeliveryError] = useState<string | null>(null);
  const [countryActionId, setCountryActionId] = useState<number | null>(null);

  useEffect(() => {
    if (!delivery || !deliveryEditor) return;
    const countries = (delivery.countries ?? []).filter((country: any) => Number(country.id) > 0);
    const cities = (delivery.cities ?? []).filter((city: any) => Number(city.id) > 0);
    const firstCountryId = Number(countries[0]?.id ?? 0);
    const firstCityId = Number(cities[0]?.id ?? 0);

    setDeliveryDraft((prev) => {
      let next = prev;
      if ((deliveryEditor === "city" || deliveryEditor === "rule") && (!prev.country_id || !countries.some((country: any) => Number(country.id) === Number(prev.country_id)))) {
        next = { ...next, country_id: firstCountryId };
      }
      if (deliveryEditor === "commune" && (!prev.city_id || !cities.some((city: any) => Number(city.id) === Number(prev.city_id)))) {
        next = { ...next, city_id: firstCityId };
      }
      if (deliveryEditor === "rule" && next.rule_type === "zone") {
        const cityStillMatches = cities.some((city: any) => Number(city.id) === Number(next.city_id) && Number(city.country_id) === Number(next.country_id));
        if (!cityStillMatches) {
          next = { ...next, city_id: Number(cities.find((city: any) => Number(city.country_id) === Number(next.country_id))?.id ?? 0) };
        }
      }
      return next === prev ? prev : next;
    });
  }, [delivery, deliveryEditor]);

  const openDeliveryEditor = (kind: Exclude<DeliveryEditor, null>) => {
    const firstCountry = Number((delivery?.countries ?? []).find((country: any) => Number(country.id) > 0)?.id ?? 0);
    const firstCity = Number((delivery?.cities ?? []).find((city: any) => Number(city.id) > 0)?.id ?? 0);
    setDeliveryError(null);
    setDeliveryDraft({
      country_code: "",
      country_name: "",
      country_id: firstCountry,
      city_id: firstCity,
      city_name: "",
      commune_name: "",
      rule_type: "fixed",
      amount: "",
      currency: "XAF",
      weight_min: "",
      weight_max: "",
      price_per_kg: "",
      free_shipping_min: "",
      is_active: true,
    });
    setDeliveryEditor(kind);
  };

  const openCountryEditor = (country?: any) => {
    const firstCity = Number((delivery?.cities ?? []).find((city: any) => Number(city.id) > 0)?.id ?? 0);
    setDeliveryError(null);
    setDeliveryDraft({
      country_code: country?.code ?? "",
      country_name: country?.name ?? "",
      country_id: Number(country?.id ?? 0),
      city_id: firstCity,
      city_name: "",
      commune_name: "",
      rule_type: "fixed",
      amount: "",
      currency: "XAF",
      weight_min: "",
      weight_max: "",
      price_per_kg: "",
      free_shipping_min: "",
      is_active: country?.active ?? true,
    });
    setDeliveryEditor("country");
  };

  const openPolicyEditor = (policy?: DeliveryPolicy) => {
    setPolicyEditor(policy ?? { id: 0, title: "", description: "", type: "delivery", active: true });
    setPolicyDraft({
      title: policy?.title ?? "",
      description: policy?.description ?? "",
      type: policy?.type ?? "delivery",
      active: policy?.active ?? true,
    });
  };

  const submitPolicy = async () => {
    if (!sessionId || !policyDraft.title.trim() || !policyDraft.description.trim()) return;
    setSavingPolicy(true);
    try {
      const res = await saveVendorPolicy(
        {
          policy_id: policyEditor?.id || undefined,
          policy_type: policyDraft.type,
          title: policyDraft.title.trim(),
          description: policyDraft.description.trim(),
          is_active: policyDraft.active,
        },
        { sessionId, boutiqueId }
      );
      if (res.ok && res.data?.success) {
        setPolicyEditor(null);
        await refresh();
      }
    } finally {
      setSavingPolicy(false);
    }
  };

  const submitDelivery = async () => {
    if (!sessionId || !deliveryEditor) return;
    setSavingDelivery(true);
    setDeliveryError(null);
    try {
      const opts = { sessionId, boutiqueId };
      const firstCountryId = Number((delivery?.countries ?? []).find((country: any) => Number(country.id) > 0)?.id ?? 0);
      const firstCityId = Number((delivery?.cities ?? []).find((city: any) => Number(city.id) > 0)?.id ?? 0);
      const selectedCountryId = Number(deliveryDraft.country_id || firstCountryId);
      const firstCityForCountry = Number((delivery?.cities ?? []).find((city: any) => Number(city.country_id) === selectedCountryId)?.id ?? firstCityId);
      const selectedCityId = Number(deliveryDraft.city_id || firstCityForCountry);
      const amount = Number(deliveryDraft.amount || 0);
      if (deliveryEditor === "city" && (selectedCountryId <= 0 || !deliveryDraft.city_name.trim())) {
        setDeliveryError("Selectionnez un pays valide et renseignez le nom de la ville.");
        return;
      }
      if (deliveryEditor === "commune" && (selectedCityId <= 0 || !deliveryDraft.commune_name.trim())) {
        setDeliveryError("Selectionnez une ville valide et renseignez le nom de la commune.");
        return;
      }
      if (deliveryEditor === "rule" && selectedCountryId <= 0) {
        setDeliveryError("Selectionnez un pays valide pour les frais de livraison.");
        return;
      }
      if (deliveryEditor === "rule" && deliveryDraft.rule_type === "zone" && selectedCityId <= 0) {
        setDeliveryError("Ajoutez ou selectionnez une ville pour ce frais par zone.");
        return;
      }
      const result =
        deliveryEditor === "country"
          ? await saveVendorCountry(
              {
                country_id: deliveryDraft.country_id || undefined,
                country_code: deliveryDraft.country_code.trim(),
                country_name: deliveryDraft.country_name.trim(),
                is_active: deliveryDraft.is_active,
              },
              opts
            )
          : deliveryEditor === "city"
            ? await saveVendorCity(
                { country_id: selectedCountryId, city_name: deliveryDraft.city_name.trim() },
                opts
              )
            : deliveryEditor === "commune"
              ? await saveVendorCommune(
                  { city_id: selectedCityId, commune_name: deliveryDraft.commune_name.trim() },
                  opts
                )
              : await saveVendorShippingRule(
                  {
                    country_id: selectedCountryId,
                    city_id: deliveryDraft.rule_type === "zone" ? selectedCityId || null : null,
                    rule_type: deliveryDraft.rule_type,
                    amount,
                    fixed_amount: amount,
                    zone_amount: amount,
                    weight_min: deliveryDraft.weight_min ? Number(deliveryDraft.weight_min) : null,
                    weight_max: deliveryDraft.weight_max ? Number(deliveryDraft.weight_max) : null,
                    weight_amount: deliveryDraft.rule_type === "weight" ? amount : null,
                    price_per_kg: deliveryDraft.price_per_kg ? Number(deliveryDraft.price_per_kg) : 0,
                    free_shipping_min: deliveryDraft.free_shipping_min ? Number(deliveryDraft.free_shipping_min) : null,
                    currency: deliveryDraft.currency.trim() || "XAF",
                    is_active: deliveryDraft.is_active,
                  },
                  opts
                );
      if (!result.ok) {
        setDeliveryError(result.error);
        return;
      }
      if (!result.data?.success) {
        setDeliveryError(result.data?.error ?? "Enregistrement impossible.");
        return;
      }
      setDeliveryEditor(null);
      await refresh();
    } finally {
      setSavingDelivery(false);
    }
  };

  const toggleCountryStatus = async (country: any) => {
    if (!sessionId || !country?.id) return;
    setCountryActionId(Number(country.id));
    setDeliveryError(null);
    try {
      const result = await setVendorCountryStatus(Number(country.id), !country.active, { sessionId, boutiqueId });
      if (!result.ok || !result.data?.success) {
        setDeliveryError(result.ok ? result.data?.error ?? "Statut pays impossible." : result.error);
        return;
      }
      await refresh();
    } finally {
      setCountryActionId(null);
    }
  };

  const deleteCountry = async (country: any) => {
    if (!sessionId || !country?.id) return;
    setCountryActionId(Number(country.id));
    setDeliveryError(null);
    try {
      const result = await deleteVendorCountry(Number(country.id), { sessionId, boutiqueId });
      if (!result.ok || !result.data?.success) {
        setDeliveryError(result.ok ? result.data?.error ?? "Suppression pays impossible." : result.error);
        return;
      }
      await refresh();
    } finally {
      setCountryActionId(null);
    }
  };

  const confirmDeleteCountry = (country: any) => {
    Alert.alert(
      "Supprimer le pays",
      "Cette action supprime aussi les villes, communes et frais lies a ce pays.",
      [
        { text: "Annuler", style: "cancel" },
        { text: "Supprimer", style: "destructive", onPress: () => void deleteCountry(country) },
      ]
    );
  };

  return (
    <View style={styles.wrap}>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.hScroll} contentContainerStyle={styles.tabBar}>
        {TABS.map((item) => (
          <TabBtn key={item.key} icon={item.icon} label={item.label} active={tab === item.key} onPress={() => setTab(item.key)} />
        ))}
      </ScrollView>

      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor="#A855F7" />}
      >
        <Header styles={styles} loading={loading} fromCache={fromCache} error={error} stats={delivery?.stats} />

        <View style={styles.searchBox}>
          <Ionicons name="search" size={13} color={styles._muted} />
          <TextInput value={search} onChangeText={setSearch} placeholder="Rechercher pays, ville, commune..." placeholderTextColor={styles._muted} style={styles.searchInput} />
        </View>

        {delivery ? <DeliveryActions styles={styles} onOpen={openDeliveryEditor} /> : null}
        {deliveryError && !deliveryEditor ? <Text style={styles.errorText}>{deliveryError}</Text> : null}

        {loading && !delivery ? <Skeleton styles={styles} /> : null}
        {tab === "zones" && delivery ? <ZonesView styles={styles} search={search} delivery={delivery} /> : null}
        {tab === "countries" && delivery ? (
          <CountriesView
            styles={styles}
            search={search}
            delivery={delivery}
            busyId={countryActionId}
            onEdit={openCountryEditor}
            onToggle={toggleCountryStatus}
            onDelete={confirmDeleteCountry}
          />
        ) : null}
        {tab === "rates" && delivery ? <RatesView styles={styles} search={search} delivery={delivery} /> : null}
        {tab === "policy" && delivery ? <PolicyView styles={styles} policies={delivery.policies} onEdit={openPolicyEditor} /> : null}

        {tab === "policy" ? (
          <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={() => openPolicyEditor()}>
            <Ionicons name="add-circle" size={15} color="#FFFFFF" />
            <Text style={styles.primaryBtnText}>Ajouter une politique</Text>
          </Pressable>
        ) : null}
      </ScrollView>

      <Modal visible={!!deliveryEditor} animationType="slide" onRequestClose={() => setDeliveryEditor(null)}>
        <View style={styles.modalRoot}>
          <View style={styles.modalTop}>
            <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setDeliveryEditor(null)}>
              <Ionicons name="close" size={18} color={styles._text} />
            </Pressable>
            <Text style={styles.modalTitle}>
              {deliveryEditor === "country"
                ? deliveryDraft.country_id
                  ? "Modifier pays"
                  : "Ajouter pays"
                : deliveryEditor === "city"
                  ? "Ajouter ville"
                  : deliveryEditor === "commune"
                    ? "Ajouter commune"
                    : "Ajouter frais"}
            </Text>
            <View style={{ width: 36 }} />
          </View>
          <ScrollView contentContainerStyle={styles.modalBody}>
            {deliveryEditor === "country" ? (
              <>
                <Field label="Code pays" value={deliveryDraft.country_code} onChangeText={(country_code) => setDeliveryDraft((p) => ({ ...p, country_code }))} styles={styles} />
                <Field label="Nom pays" value={deliveryDraft.country_name} onChangeText={(country_name) => setDeliveryDraft((p) => ({ ...p, country_name }))} styles={styles} />
                <View style={styles.switchRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.cardTitle}>Pays actif</Text>
                    <Text style={styles.subText}>Disponible dans les zones et les frais de livraison.</Text>
                  </View>
                  <Switch value={deliveryDraft.is_active} onValueChange={(is_active) => setDeliveryDraft((p) => ({ ...p, is_active }))} />
                </View>
              </>
            ) : null}

            {deliveryEditor === "city" ? (
              <>
                <SelectorChips
                  title="Pays"
                  styles={styles}
                  items={delivery?.countries ?? []}
                  selectedId={deliveryDraft.country_id}
                  getLabel={(item: any) => item.name}
                  onSelect={(country_id) => setDeliveryDraft((p) => ({ ...p, country_id: Number(country_id) }))}
                />
                <Field label="Nom ville" value={deliveryDraft.city_name} onChangeText={(city_name) => setDeliveryDraft((p) => ({ ...p, city_name }))} styles={styles} />
              </>
            ) : null}

            {deliveryEditor === "commune" ? (
              <>
                <SelectorChips
                  title="Ville"
                  styles={styles}
                  items={delivery?.cities ?? []}
                  selectedId={deliveryDraft.city_id}
                  getLabel={(item: any) => item.name}
                  onSelect={(city_id) => setDeliveryDraft((p) => ({ ...p, city_id: Number(city_id) }))}
                />
                <Field label="Nom commune" value={deliveryDraft.commune_name} onChangeText={(commune_name) => setDeliveryDraft((p) => ({ ...p, commune_name }))} styles={styles} />
              </>
            ) : null}

            {deliveryEditor === "rule" ? (
              <>
                <SelectorChips
                  title="Pays"
                  styles={styles}
                  items={delivery?.countries ?? []}
                  selectedId={deliveryDraft.country_id}
                  getLabel={(item: any) => item.name}
                  onSelect={(country_id) => {
                    const nextCountryId = Number(country_id);
                    const nextCityId = Number((delivery?.cities ?? []).find((city: any) => Number(city.country_id) === nextCountryId)?.id ?? 0);
                    setDeliveryDraft((p) => ({ ...p, country_id: nextCountryId, city_id: nextCityId }));
                  }}
                />
                <Text style={styles.fieldLabel}>Type de frais</Text>
                <View style={styles.segmentRow}>
                  {(["fixed", "zone", "weight"] as const).map((type) => (
                    <Pressable
                      key={type}
                      accessibilityRole="button"
                      style={[styles.segmentBtn, deliveryDraft.rule_type === type && styles.segmentBtnActive]}
                      onPress={() => setDeliveryDraft((p) => ({ ...p, rule_type: type }))}
                    >
                      <Text style={[styles.segmentText, deliveryDraft.rule_type === type && { color: "#FFFFFF" }]}>{labelRuleType(type)}</Text>
                    </Pressable>
                  ))}
                </View>
                {deliveryDraft.rule_type === "zone" ? (
                  <SelectorChips
                    title="Ville"
                    styles={styles}
                    items={(delivery?.cities ?? []).filter((city: any) => Number(city.country_id) === Number(deliveryDraft.country_id))}
                    selectedId={deliveryDraft.city_id}
                    getLabel={(item: any) => item.name}
                    onSelect={(city_id) => setDeliveryDraft((p) => ({ ...p, city_id: Number(city_id) }))}
                  />
                ) : null}
                <Field label={deliveryDraft.rule_type === "weight" ? "Montant tranche poids" : "Montant"} value={deliveryDraft.amount} onChangeText={(amount) => setDeliveryDraft((p) => ({ ...p, amount }))} styles={styles} />
                {deliveryDraft.rule_type === "weight" ? (
                  <>
                    <Field label="Poids min" value={deliveryDraft.weight_min} onChangeText={(weight_min) => setDeliveryDraft((p) => ({ ...p, weight_min }))} styles={styles} />
                    <Field label="Poids max" value={deliveryDraft.weight_max} onChangeText={(weight_max) => setDeliveryDraft((p) => ({ ...p, weight_max }))} styles={styles} />
                    <Field label="Prix par kg" value={deliveryDraft.price_per_kg} onChangeText={(price_per_kg) => setDeliveryDraft((p) => ({ ...p, price_per_kg }))} styles={styles} />
                  </>
                ) : null}
                <Field label="Devise" value={deliveryDraft.currency} onChangeText={(currency) => setDeliveryDraft((p) => ({ ...p, currency }))} styles={styles} />
                <Field label="Livraison offerte des" value={deliveryDraft.free_shipping_min} onChangeText={(free_shipping_min) => setDeliveryDraft((p) => ({ ...p, free_shipping_min }))} styles={styles} />
                <View style={styles.switchRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.cardTitle}>Regle active</Text>
                    <Text style={styles.subText}>Disponible immediatement dans le calcul livraison.</Text>
                  </View>
                  <Switch value={deliveryDraft.is_active} onValueChange={(is_active) => setDeliveryDraft((p) => ({ ...p, is_active }))} />
                </View>
              </>
            ) : null}

            {deliveryError ? <Text style={styles.errorText}>{deliveryError}</Text> : null}
            <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={submitDelivery} disabled={savingDelivery}>
              {savingDelivery ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="save" size={14} color="#FFFFFF" />}
              <Text style={styles.primaryBtnText}>Enregistrer</Text>
            </Pressable>
          </ScrollView>
        </View>
      </Modal>

      <Modal visible={!!policyEditor} animationType="slide" onRequestClose={() => setPolicyEditor(null)}>
        <View style={styles.modalRoot}>
          <View style={styles.modalTop}>
            <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setPolicyEditor(null)}>
              <Ionicons name="close" size={18} color={styles._text} />
            </Pressable>
            <Text style={styles.modalTitle}>{policyEditor?.id ? "Modifier la politique" : "Nouvelle politique"}</Text>
            <View style={{ width: 36 }} />
          </View>
          <ScrollView contentContainerStyle={styles.modalBody}>
            <Field label="Type" value={policyDraft.type} onChangeText={(type) => setPolicyDraft((p) => ({ ...p, type }))} styles={styles} />
            <Field label="Titre" value={policyDraft.title} onChangeText={(title) => setPolicyDraft((p) => ({ ...p, title }))} styles={styles} />
            <Field label="Description" value={policyDraft.description} multiline onChangeText={(description) => setPolicyDraft((p) => ({ ...p, description }))} styles={styles} />
            <View style={styles.switchRow}>
              <View style={{ flex: 1 }}>
                <Text style={styles.cardTitle}>Active</Text>
                <Text style={styles.subText}>Visible par les clients de la boutique.</Text>
              </View>
              <Switch value={policyDraft.active} onValueChange={(active) => setPolicyDraft((p) => ({ ...p, active }))} />
            </View>
            <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={submitPolicy} disabled={savingPolicy}>
              {savingPolicy ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="save" size={14} color="#FFFFFF" />}
              <Text style={styles.primaryBtnText}>Enregistrer</Text>
            </Pressable>
          </ScrollView>
        </View>
      </Modal>
    </View>
  );
}

function DeliveryActions({ styles, onOpen }: { styles: ReturnType<typeof makeStyles>; onOpen: (kind: Exclude<DeliveryEditor, null>) => void }) {
  const actions: Array<{ key: Exclude<DeliveryEditor, null>; label: string; icon: keyof typeof Ionicons.glyphMap }> = [
    { key: "country", label: "Pays", icon: "flag" },
    { key: "city", label: "Ville", icon: "business" },
    { key: "commune", label: "Commune", icon: "location" },
    { key: "rule", label: "Frais", icon: "cash" },
  ];
  return (
    <View style={styles.actionGrid}>
      {actions.map((action) => (
        <Pressable key={action.key} accessibilityRole="button" style={styles.actionBtn} onPress={() => onOpen(action.key)}>
          <Ionicons name={action.icon} size={14} color="#A855F7" />
          <Text style={styles.actionText}>{action.label}</Text>
        </Pressable>
      ))}
    </View>
  );
}

function SelectorChips({
  title,
  items,
  selectedId,
  getLabel,
  onSelect,
  styles,
}: {
  title: string;
  items: any[];
  selectedId: number;
  getLabel: (item: any) => string;
  onSelect: (id: number) => void;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <View style={{ gap: 7 }}>
      <Text style={styles.fieldLabel}>{title}</Text>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.selectorRow}>
        {items.map((item, index) => {
          const itemId = Number(item.id);
          const active = itemId === Number(selectedId);
          return (
            <Pressable key={`${title}-${itemId}-${index}-${getLabel(item)}`} accessibilityRole="button" style={[styles.selectorChip, active && styles.selectorChipActive]} onPress={() => onSelect(itemId)}>
              <Text style={[styles.selectorText, active && { color: "#FFFFFF" }]} numberOfLines={1}>{getLabel(item)}</Text>
            </Pressable>
          );
        })}
        {items.length === 0 ? <Text style={styles.emptyInline}>Aucune option disponible.</Text> : null}
      </ScrollView>
    </View>
  );
}

function Header({ styles, stats, loading, fromCache, error }: { styles: ReturnType<typeof makeStyles>; stats?: any; loading: boolean; fromCache: boolean; error: string | null }) {
  return (
    <LinearGradient colors={["#0F172A", "#7C3AED", "#06B6D4"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
      <View style={styles.heroBadge}><Ionicons name="navigate-circle" size={16} color="#FACC15" /></View>
      <Text style={styles.heroEyebrow}>LIVRAISON MULTI-ZONES</Text>
      <Text style={styles.heroTitle}>{loading ? "Synchronisation..." : `${stats?.countries ?? 0} pays · ${stats?.active_rules ?? 0} regles actives`}</Text>
      <View style={styles.heroStats}>
        <Stat value={String(stats?.countries ?? 0)} label="Pays" />
        <Stat value={String(stats?.cities ?? 0)} label="Villes" />
        <Stat value={String(stats?.communes ?? 0)} label="Communes" />
        <Stat value={String(stats?.rules ?? 0)} label="Regles" />
      </View>
      {fromCache || error ? <Text style={styles.syncNote}>{error ? `Mode cache: ${error}` : "Cache local actif · synchro auto"}</Text> : null}
    </LinearGradient>
  );
}

function ZonesView({ styles, delivery, search }: { styles: ReturnType<typeof makeStyles>; delivery: any; search: string }) {
  const q = search.trim().toLowerCase();
  const countries = delivery.countries.filter((c: any) => !q || String(c.name ?? "").toLowerCase().includes(q) || String(c.code ?? "").toLowerCase().includes(q));
  return (
    <>
      {countries.map((country: any, countryIndex: number) => {
        const cities = delivery.cities.filter((city: any) => Number(city.country_id) === Number(country.id));
        const cityCount = cities.length;
        const communeCount = delivery.communes.filter((co: any) => cities.some((city: any) => Number(city.id) === Number(co.city_id))).length;
        const rules = delivery.rules.filter((r: any) => Number(r.country_id) === Number(country.id));
        return (
          <View key={`zone-country-${country.id}-${countryIndex}-${country.code}`} style={styles.card}>
            <View style={styles.row}>
              <View style={styles.zoneIcon}><Ionicons name="flag" size={15} color="#A855F7" /></View>
              <View style={{ flex: 1 }}>
                <Text style={styles.cardTitle}>{country.name}</Text>
                <Text style={styles.subText}>{country.code || "Code pays"} · {cityCount} villes · {communeCount} communes</Text>
              </View>
              <View style={styles.statusPill}><Text style={styles.statusPillText}>{rules.length} frais</Text></View>
            </View>
            <View style={styles.chipsRow}>
              {cities.slice(0, 8).map((city: any, cityIndex: number) => (
                <View key={`zone-city-${city.id}-${cityIndex}-${city.name}`} style={styles.chip}><Ionicons name="location-outline" size={10} color="#06B6D4" /><Text style={styles.chipText}>{city.name}</Text></View>
              ))}
              {cityCount === 0 ? <Text style={styles.emptyInline}>Aucune ville configuree.</Text> : null}
            </View>
          </View>
        );
      })}
      {countries.length === 0 ? <Empty styles={styles} label="Aucune zone ne correspond a la recherche." /> : null}
    </>
  );
}

function CountriesView({
  styles,
  delivery,
  search,
  busyId,
  onEdit,
  onToggle,
  onDelete,
}: {
  styles: ReturnType<typeof makeStyles>;
  delivery: any;
  search: string;
  busyId: number | null;
  onEdit: (country: any) => void;
  onToggle: (country: any) => void;
  onDelete: (country: any) => void;
}) {
  const q = search.trim().toLowerCase();
  const countries = delivery.countries.filter((c: any) => !q || String(c.name ?? "").toLowerCase().includes(q) || String(c.code ?? "").toLowerCase().includes(q));
  return (
    <>
      {countries.map((country: any, index: number) => {
        const active = country.active !== false;
        const busy = busyId === Number(country.id);
        return (
          <View key={`country-${country.id}-${index}-${country.code}`} style={styles.countryRow}>
            <View style={styles.countryFlag}><Text style={styles.flagText}>{country.code || "--"}</Text></View>
            <View style={{ flex: 1 }}>
              <Text style={styles.countryName}>{country.name}</Text>
              <Text style={styles.subText}>Synchronise depuis tbl_boutique_country</Text>
            </View>
            <View style={[styles.statusPill, { backgroundColor: active ? "rgba(34,197,94,0.13)" : "rgba(148,163,184,0.13)" }]}>
              <Text style={[styles.statusPillText, { color: active ? "#22C55E" : "#94A3B8" }]}>{active ? "Actif" : "Off"}</Text>
            </View>
            <View style={styles.rowActions}>
              <Pressable accessibilityRole="button" disabled={busy} style={styles.miniAction} onPress={() => onEdit(country)}>
                <Ionicons name="create-outline" size={13} color="#A855F7" />
              </Pressable>
              <Pressable accessibilityRole="button" disabled={busy} style={styles.miniAction} onPress={() => onToggle(country)}>
                {busy ? <ActivityIndicator size="small" color="#A855F7" /> : <Ionicons name={active ? "pause-circle-outline" : "play-circle-outline"} size={13} color={active ? "#F59E0B" : "#22C55E"} />}
              </Pressable>
              <Pressable accessibilityRole="button" disabled={busy} style={styles.miniActionDanger} onPress={() => onDelete(country)}>
                <Ionicons name="trash-outline" size={13} color="#EF4444" />
              </Pressable>
            </View>
          </View>
        );
      })}
      {countries.length === 0 ? <Empty styles={styles} label="Aucun pays configure." /> : null}
    </>
  );
}

function RatesView({ styles, delivery, search }: { styles: ReturnType<typeof makeStyles>; delivery: any; search: string }) {
  const q = search.trim().toLowerCase();
  const rules = delivery.rules.filter((r: any) => !q || `${r.country ?? ""} ${r.city ?? ""} ${r.commune ?? ""} ${r.rule_type ?? ""}`.toLowerCase().includes(q));
  return (
    <>
      {rules.map((rule: any, index: number) => (
        <View key={`rate-${rule.id}-${index}-${rule.country}-${rule.city}`} style={styles.card}>
          <View style={styles.row}>
            <View style={styles.rateIcon}><Ionicons name={rule.rule_type === "weight" ? "cube" : "cash"} size={14} color="#F59E0B" /></View>
            <View style={{ flex: 1 }}>
              <Text style={styles.cardTitle}>{rule.country || "Pays"} {rule.city ? `· ${rule.city}` : ""} {rule.commune ? `· ${rule.commune}` : ""}</Text>
              <Text style={styles.subText}>{labelRuleType(rule.rule_type)} · {rule.amount.toLocaleString("fr-FR")} {rule.currency}</Text>
            </View>
            <View style={[styles.statusPill, { backgroundColor: rule.active ? "rgba(34,197,94,0.13)" : "rgba(148,163,184,0.13)" }]}>
              <Text style={[styles.statusPillText, { color: rule.active ? "#22C55E" : "#94A3B8" }]}>{rule.active ? "Actif" : "Off"}</Text>
            </View>
          </View>
          <View style={styles.metaGrid}>
            <Meta label="Poids" value={rule.weight_min || rule.weight_max ? `${rule.weight_min ?? 0}-${rule.weight_max ?? "∞"} kg` : "Tous"} />
            <Meta label="Prix/kg" value={rule.price_per_kg ? `${rule.price_per_kg} ${rule.currency}` : "-"} />
            <Meta label="Offert des" value={rule.free_shipping_min ? `${rule.free_shipping_min} ${rule.currency}` : "-"} />
          </View>
        </View>
      ))}
      {rules.length === 0 ? <Empty styles={styles} label="Aucune regle de frais configuree." /> : null}
    </>
  );
}

function PolicyView({ styles, policies, onEdit }: { styles: ReturnType<typeof makeStyles>; policies: DeliveryPolicy[]; onEdit: (policy: DeliveryPolicy) => void }) {
  return (
    <>
      {policies.map((policy, index) => (
        <Pressable key={`policy-${policy.id}-${index}-${policy.type}`} accessibilityRole="button" style={styles.policyCard} onPress={() => onEdit(policy)}>
          <View style={styles.policyHead}>
            <View style={styles.policyIcon}><Ionicons name={policy.type === "return" ? "return-down-back" : "shield-checkmark"} size={13} color="#A855F7" /></View>
            <View style={{ flex: 1 }}>
              <Text style={styles.policyTitle}>{policy.title}</Text>
              <Text style={styles.subText}>{policy.type} · {policy.active ? "active" : "inactive"}</Text>
            </View>
            <Ionicons name="create-outline" size={14} color="#A855F7" />
          </View>
          <Text style={styles.policyBody}>{policy.description}</Text>
        </Pressable>
      ))}
      {policies.length === 0 ? <Empty styles={styles} label="Aucune politique enregistree." /> : null}
    </>
  );
}

function TabBtn({ icon, label, active, onPress }: { icon: keyof typeof Ionicons.glyphMap; label: string; active: boolean; onPress: () => void }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={[s.tab, active && s.tabActive]}>
      <Ionicons name={icon} size={10} color={active ? "#FFFFFF" : s._muted} />
      <Text style={[s.tabText, active && { color: "#FFFFFF" }]}>{label}</Text>
    </Pressable>
  );
}

function Skeleton({ styles }: { styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.card}>
      <ActivityIndicator color="#A855F7" />
      <Text style={styles.subText}>Chargement des zones de livraison...</Text>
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

function Stat({ value, label }: { value: string; label: string }) {
  return (
    <View style={{ alignItems: "center", flex: 1 }}>
      <Text style={{ color: "#FFFFFF", fontSize: 13, fontWeight: "900" }}>{value}</Text>
      <Text style={{ color: "rgba(255,255,255,0.78)", fontSize: 8.5, fontWeight: "700" }}>{label}</Text>
    </View>
  );
}

function Meta({ label, value }: { label: string; value: string }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  return (
    <View style={s.metaCell}>
      <Text style={s.metaLabel}>{label}</Text>
      <Text style={s.metaValue}>{value}</Text>
    </View>
  );
}

function Field({ label, value, onChangeText, multiline, styles }: { label: string; value: string; onChangeText: (value: string) => void; multiline?: boolean; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.field}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <TextInput value={value} onChangeText={onChangeText} multiline={multiline} style={[styles.fieldInput, multiline && styles.fieldInputLarge]} placeholderTextColor={styles._muted} />
    </View>
  );
}

function labelRuleType(value: string) {
  if (value === "fixed") return "Frais fixe";
  if (value === "zone") return "Par zone";
  if (value === "weight") return "Par poids";
  return value || "Regle";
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
    hScroll: { flexGrow: 0, flexShrink: 0 },
    scroll: { padding: 10, gap: 10, paddingBottom: 90 },
    row: { flexDirection: "row", alignItems: "center", gap: 8 },
    tabBar: { paddingHorizontal: 8, paddingBottom: 4, gap: 5 },
    tab: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 10, height: 28, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    tabActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    tabText: { color: text, fontSize: 10, fontWeight: "900" },
    hero: { borderRadius: 16, padding: 13, gap: 5 },
    heroBadge: { width: 30, height: 30, borderRadius: 10, backgroundColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
    heroEyebrow: { color: "#FACC15", fontSize: 9, fontWeight: "900", letterSpacing: 1 },
    heroTitle: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
    heroStats: { flexDirection: "row", paddingTop: 8, marginTop: 4, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.18)" },
    syncNote: { color: "rgba(255,255,255,0.82)", fontSize: 9, fontWeight: "700" },
    searchBox: { flexDirection: "row", alignItems: "center", gap: 7, height: 38, paddingHorizontal: 10, borderRadius: 12, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    searchInput: { flex: 1, color: text, fontSize: 11.5, fontWeight: "700", paddingVertical: 0 },
    actionGrid: { flexDirection: "row", gap: 7, flexWrap: "wrap" },
    actionBtn: { flexGrow: 1, minWidth: 74, minHeight: 38, borderRadius: 13, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 5, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    actionText: { color: text, fontSize: 10.5, fontWeight: "900" },
    card: { backgroundColor: cardBg, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border, gap: 8 },
    cardTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    subText: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    zoneIcon: { width: 36, height: 36, borderRadius: 12, backgroundColor: "rgba(168,85,247,0.14)", alignItems: "center", justifyContent: "center" },
    rateIcon: { width: 34, height: 34, borderRadius: 11, backgroundColor: "rgba(245,158,11,0.14)", alignItems: "center", justifyContent: "center" },
    chipsRow: { flexDirection: "row", gap: 6, flexWrap: "wrap" },
    chip: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    chipText: { color: text, fontSize: 9.5, fontWeight: "800" },
    emptyInline: { color: muted, fontSize: 10, fontWeight: "700" },
    countryRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    countryFlag: { width: 38, height: 38, borderRadius: 12, backgroundColor: subtle, alignItems: "center", justifyContent: "center" },
    flagText: { color: text, fontSize: 10, fontWeight: "900" },
    countryName: { color: text, fontSize: 12.5, fontWeight: "900" },
    rowActions: { flexDirection: "row", alignItems: "center", gap: 5 },
    miniAction: { width: 30, height: 30, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    miniActionDanger: { width: 30, height: 30, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(239,68,68,0.10)", borderWidth: 1, borderColor: "rgba(239,68,68,0.22)" },
    statusPill: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.13)" },
    statusPillText: { color: "#A855F7", fontSize: 8.5, fontWeight: "900" },
    metaGrid: { flexDirection: "row", gap: 6 },
    metaCell: { flex: 1, padding: 8, borderRadius: 10, backgroundColor: subtle },
    metaLabel: { color: muted, fontSize: 8.5, fontWeight: "800" },
    metaValue: { color: text, fontSize: 10.5, fontWeight: "900", marginTop: 2 },
    policyCard: { backgroundColor: cardBg, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border, gap: 7 },
    policyHead: { flexDirection: "row", alignItems: "center", gap: 8 },
    policyIcon: { width: 30, height: 30, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.14)" },
    policyTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    policyBody: { color: muted, fontSize: 10.5, fontWeight: "600", lineHeight: 15 },
    primaryBtn: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 7, minHeight: 42, borderRadius: 13, backgroundColor: "#7C3AED", paddingHorizontal: 12 },
    primaryBtnText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
    empty: { alignItems: "center", justifyContent: "center", paddingVertical: 42, gap: 8 },
    emptyText: { color: muted, fontSize: 11, fontWeight: "800" },
    modalRoot: { flex: 1, backgroundColor: bg },
    modalTop: { flexDirection: "row", alignItems: "center", gap: 8, padding: 12, borderBottomWidth: 1, borderBottomColor: border },
    iconBtn: { width: 36, height: 36, borderRadius: 18, alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    modalTitle: { flex: 1, color: text, fontSize: 15, fontWeight: "900", textAlign: "center" },
    modalBody: { padding: 12, gap: 12, paddingBottom: 40 },
    field: { gap: 5 },
    fieldLabel: { color: muted, fontSize: 10, fontWeight: "900" },
    fieldInput: { minHeight: 42, borderRadius: 12, paddingHorizontal: 10, backgroundColor: cardBg, borderWidth: 1, borderColor: border, color: text, fontSize: 12, fontWeight: "700" },
    fieldInputLarge: { minHeight: 150, paddingTop: 10, textAlignVertical: "top" },
    selectorRow: { gap: 7, paddingRight: 10 },
    selectorChip: { maxWidth: 170, minHeight: 34, borderRadius: 999, alignItems: "center", justifyContent: "center", paddingHorizontal: 12, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    selectorChipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    selectorText: { color: text, fontSize: 10.5, fontWeight: "900" },
    segmentRow: { flexDirection: "row", gap: 7 },
    segmentBtn: { flex: 1, minHeight: 36, borderRadius: 12, alignItems: "center", justifyContent: "center", backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    segmentBtnActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    segmentText: { color: text, fontSize: 10, fontWeight: "900" },
    switchRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 12, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    errorText: { color: "#EF4444", fontSize: 10.5, fontWeight: "800" },
  }), { _muted: muted, _text: text });
}
