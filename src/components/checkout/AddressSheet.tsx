import { Ionicons } from "@expo/vector-icons";
import * as Location from "expo-location";
import React, { useEffect, useMemo, useState } from "react";
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { deleteAddress, saveAddress, type SavedAddress } from "../../api/delivery";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";

type Props = {
  visible: boolean;
  shopName: string;
  covered?: string[];
  addresses: SavedAddress[];
  selectedId?: number;
  onClose: () => void;
  onSelect: (address: SavedAddress) => void;
  onChanged: () => void | Promise<void>;
};

const LABELS = ["Maison", "Bureau", "Autre"];

const EMPTY: SavedAddress = {
  id: 0,
  label: "Maison",
  recipient_name: "",
  phone: "",
  country: "RDC",
  province: "",
  city: "",
  commune: "",
  quartier: "",
  avenue: "",
  number: "",
  landmark: "",
  latitude: null,
  longitude: null,
  instructions: "",
};

function lineOf(a: SavedAddress) {
  if (a.line) return a.line;
  return [[a.number, a.avenue].filter(Boolean).join(" "), a.quartier, a.commune, a.city, a.country].filter(Boolean).join(", ");
}

/** Choix et création des adresses de livraison, une adresse par boutique du panier. */
export default function AddressSheet({ visible, shopName, covered, addresses, selectedId, onClose, onSelect, onChanged }: Props) {
  const { mode } = useTheme();
  const { sessionId, user } = useAuth();
  const isDark = mode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  const [view, setView] = useState<"list" | "form">("list");
  const [draft, setDraft] = useState<SavedAddress>(EMPTY);
  const [makeDefault, setMakeDefault] = useState(false);
  const [saving, setSaving] = useState(false);
  const [locating, setLocating] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (!visible) return;
    setError(null);
    if (addresses.length === 0) {
      setDraft({ ...EMPTY, recipient_name: user?.name || "", phone: user?.phone || "" });
      setMakeDefault(true);
      setView("form");
    } else {
      setView("list");
    }
  }, [visible]);

  const patch = (p: Partial<SavedAddress>) => setDraft((d) => ({ ...d, ...p }));

  const openForm = (address?: SavedAddress) => {
    setError(null);
    setDraft(address ? { ...address } : { ...EMPTY, recipient_name: user?.name || "", phone: user?.phone || "" });
    setMakeDefault(address ? !!address.is_default : addresses.length === 0);
    setView("form");
  };

  const useMyPosition = async () => {
    setLocating(true);
    setError(null);
    try {
      const perm = await Location.requestForegroundPermissionsAsync();
      if (!perm.granted) {
        setError("Autorisez la localisation pour enregistrer votre position.");
        return;
      }
      const pos = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
      const lat = Number(pos.coords.latitude.toFixed(7));
      const lng = Number(pos.coords.longitude.toFixed(7));
      const next: Partial<SavedAddress> = { latitude: lat, longitude: lng };
      try {
        const [place] = await Location.reverseGeocodeAsync({ latitude: lat, longitude: lng });
        if (place) {
          if (!draft.city && (place.city || place.subregion)) next.city = place.city || place.subregion || "";
          if (!draft.quartier && place.district) next.quartier = place.district;
          if (!draft.country && place.country) next.country = place.country;
          if (!draft.avenue && place.street) next.avenue = place.street;
        }
      } catch {
        // le géocodage inverse est facultatif
      }
      patch(next);
    } catch {
      setError("Position indisponible pour le moment.");
    } finally {
      setLocating(false);
    }
  };

  const submit = async () => {
    setError(null);
    if (!draft.recipient_name.trim()) return setError("Indiquez le nom du destinataire.");
    if (draft.phone.replace(/\D/g, "").length < 8) return setError("Indiquez un numéro de téléphone valide.");
    if (!draft.country.trim() || !draft.city.trim()) return setError("Indiquez au moins le pays et la ville.");
    setSaving(true);
    const res = await saveAddress({ ...draft, id: draft.id || undefined, is_default: makeDefault }, sessionId);
    setSaving(false);
    if (!res.ok || !res.data?.success) return setError(res.ok ? res.data?.error ?? "Enregistrement impossible." : res.error);
    await onChanged();
    const saved = res.data.address ?? { ...draft, id: res.data.id };
    onSelect(saved);
  };

  const remove = (a: SavedAddress) => {
    Alert.alert("Supprimer cette adresse ?", lineOf(a), [
      { text: "Annuler", style: "cancel" },
      {
        text: "Supprimer",
        style: "destructive",
        onPress: async () => {
          const res = await deleteAddress(a.id, sessionId);
          if (res.ok && res.data?.success) await onChanged();
          else setError(res.ok ? res.data?.error ?? "Suppression impossible." : res.error);
        },
      },
    ]);
  };

  const input = (key: keyof SavedAddress, placeholder: string, extra?: object) => (
    <TextInput
      value={String(draft[key] ?? "")}
      onChangeText={(v) => patch({ [key]: v } as Partial<SavedAddress>)}
      placeholder={placeholder}
      placeholderTextColor={s._muted}
      style={s.input}
      {...extra}
    />
  );

  return (
    <Modal visible={visible} animationType="slide" onRequestClose={onClose}>
      <SafeAreaView style={s.root} edges={["top", "bottom"]}>
        <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === "ios" ? "padding" : undefined}>
          <View style={s.top}>
            <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={view === "form" && addresses.length > 0 ? () => setView("list") : onClose} style={s.iconBtn} hitSlop={8}>
              <Ionicons name={view === "form" && addresses.length > 0 ? "chevron-back" : "close"} size={24} color={s._text} />
            </Pressable>
            <View style={{ flex: 1, alignItems: "center" }}>
              <Text style={s.title}>{view === "list" ? "Adresse de livraison" : draft.id ? "Modifier l'adresse" : "Nouvelle adresse"}</Text>
              <Text style={s.titleSub} numberOfLines={1}>Pour {shopName}</Text>
            </View>
            <View style={{ width: 44 }} />
          </View>

          {view === "list" ? (
            <ScrollView contentContainerStyle={s.body}>
              {covered && covered.length > 0 ? (
                <View style={s.tip}>
                  <Text style={s.tipTitle}>Cette boutique livre</Text>
                  <Text style={s.tipText}>{covered.join(" · ")}</Text>
                </View>
              ) : null}
              {addresses.map((a) => {
                const active = a.id === selectedId;
                return (
                  <Pressable key={a.id} accessibilityRole="radio" accessibilityState={{ selected: active }} onPress={() => onSelect(a)} style={[s.addrCard, active && s.addrActive]}>
                    <View style={[s.radio, active && s.radioOn]}>{active ? <View style={s.radioDot} /> : null}</View>
                    <View style={{ flex: 1, gap: 3 }}>
                      <View style={s.row}>
                        <Text style={s.addrLabel}>{a.label || "Adresse"}</Text>
                        {a.is_default ? <View style={s.badge}><Text style={s.badgeText}>Par défaut</Text></View> : null}
                      </View>
                      <Text style={s.addrName}>{a.recipient_name} · {a.phone}</Text>
                      <Text style={s.addrLine}>{lineOf(a)}</Text>
                      {a.landmark ? <Text style={s.addrLine}>Repère : {a.landmark}</Text> : null}
                    </View>
                    <View style={{ gap: 6 }}>
                      <Pressable accessibilityRole="button" accessibilityLabel="Modifier" onPress={() => openForm(a)} hitSlop={8} style={s.smallBtn}>
                        <Ionicons name="create-outline" size={19} color={s._text} />
                      </Pressable>
                      <Pressable accessibilityRole="button" accessibilityLabel="Supprimer" onPress={() => remove(a)} hitSlop={8} style={s.smallBtn}>
                        <Ionicons name="trash-outline" size={19} color={s._muted} />
                      </Pressable>
                    </View>
                  </Pressable>
                );
              })}
              {error ? <Text style={s.error}>{error}</Text> : null}
              <Pressable accessibilityRole="button" onPress={() => openForm()} style={s.primary}>
                <Ionicons name="add" size={22} color="#FFFFFF" />
                <Text style={s.primaryText}>Ajouter une adresse</Text>
              </Pressable>
            </ScrollView>
          ) : (
            <ScrollView contentContainerStyle={s.body} keyboardShouldPersistTaps="handled">
              <Text style={s.label}>Nom de l'adresse</Text>
              <View style={s.chips}>
                {LABELS.map((l) => (
                  <Pressable key={l} accessibilityRole="button" onPress={() => patch({ label: l })} style={[s.chip, draft.label === l && s.chipOn]}>
                    <Text style={[s.chipText, draft.label === l && s.chipTextOn]}>{l}</Text>
                  </Pressable>
                ))}
              </View>

              <Text style={s.label}>Destinataire</Text>
              {input("recipient_name", "Nom complet")}
              {input("phone", "Téléphone (ex. +243 81 000 00 00)", { keyboardType: "phone-pad" })}

              <Text style={s.label}>Localisation</Text>
              {input("country", "Pays")}
              {input("province", "Province (optionnel)")}
              {input("city", "Ville")}
              {input("commune", "Commune")}
              {input("quartier", "Quartier")}
              <View style={s.rowGap}>
                <TextInput value={draft.avenue} onChangeText={(v) => patch({ avenue: v })} placeholder="Avenue / rue" placeholderTextColor={s._muted} style={[s.input, { flex: 1 }]} />
                <TextInput value={draft.number} onChangeText={(v) => patch({ number: v })} placeholder="N°" placeholderTextColor={s._muted} style={[s.input, { width: 90 }]} />
              </View>
              {input("landmark", "Point de repère (ex. près de l'église)")}
              {input("instructions", "Instructions pour le livreur", { multiline: true })}

              <Pressable accessibilityRole="button" onPress={() => void useMyPosition()} disabled={locating} style={s.gpsBtn}>
                {locating ? <ActivityIndicator color={s._text} /> : <Ionicons name="locate-outline" size={21} color={s._text} />}
                <Text style={s.gpsText}>{draft.latitude && draft.longitude ? "Position enregistrée · actualiser" : "Utiliser ma position actuelle"}</Text>
              </Pressable>
              {draft.latitude && draft.longitude ? <Text style={s.hint}>{`GPS ${draft.latitude.toFixed(5)}, ${draft.longitude.toFixed(5)} : visible uniquement du livreur concerné.`}</Text> : null}

              <View style={s.switchRow}>
                <Text style={s.switchText}>Utiliser par défaut</Text>
                <Switch value={makeDefault} onValueChange={setMakeDefault} trackColor={{ false: isDark ? "#3A3A3A" : "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
              </View>

              {error ? <Text style={s.error}>{error}</Text> : null}
              <Pressable accessibilityRole="button" onPress={submit} disabled={saving} style={s.primary}>
                {saving ? <ActivityIndicator color="#FFFFFF" /> : <Text style={s.primaryText}>Enregistrer et utiliser</Text>}
              </Pressable>
            </ScrollView>
          )}
        </KeyboardAvoidingView>
      </SafeAreaView>
    </Modal>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0A0A0A" : "#FFFFFF";
  const card = isDark ? "#161616" : "#F6F6F6";
  const border = isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)";
  const text = isDark ? "#FAFAFA" : "#141414";
  const muted = isDark ? "#A3A3A3" : "#6B6B6B";
  const ink = isDark ? "#FAFAFA" : "#141414";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  const sheet = StyleSheet.create({
    root: { flex: 1, backgroundColor: bg },
    top: { flexDirection: "row", alignItems: "center", paddingHorizontal: 10, height: 64, borderBottomWidth: 1, borderBottomColor: border },
    iconBtn: { width: 44, height: 44, borderRadius: 22, alignItems: "center", justifyContent: "center" },
    title: { color: text, fontSize: 18, fontWeight: "900" },
    titleSub: { color: muted, fontSize: 12.5 },
    body: { padding: 16, paddingBottom: 60, gap: 12 },
    tip: { backgroundColor: card, borderRadius: 14, padding: 14, gap: 3, borderLeftWidth: 3, borderLeftColor: "#C8441A" },
    tipTitle: { color: text, fontSize: 13.5, fontWeight: "800" },
    tipText: { color: muted, fontSize: 13, lineHeight: 18 },
    addrCard: { flexDirection: "row", gap: 12, alignItems: "flex-start", backgroundColor: card, borderRadius: 18, padding: 16, borderWidth: 1.5, borderColor: border },
    addrActive: { borderColor: "#C8441A" },
    radio: { width: 24, height: 24, borderRadius: 12, borderWidth: 2, borderColor: muted, alignItems: "center", justifyContent: "center", marginTop: 2 },
    radioOn: { borderColor: "#C8441A" },
    radioDot: { width: 12, height: 12, borderRadius: 6, backgroundColor: "#C8441A" },
    row: { flexDirection: "row", alignItems: "center", gap: 8 },
    addrLabel: { color: text, fontSize: 16.5, fontWeight: "900" },
    addrName: { color: text, fontSize: 14, fontWeight: "700" },
    addrLine: { color: muted, fontSize: 13.5, lineHeight: 19 },
    badge: { backgroundColor: "rgba(200,68,26,0.14)", borderRadius: 8, paddingHorizontal: 8, paddingVertical: 3 },
    badgeText: { color: "#C8441A", fontSize: 11.5, fontWeight: "900" },
    smallBtn: { width: 36, height: 36, borderRadius: 18, alignItems: "center", justifyContent: "center", backgroundColor: bg },
    primary: { height: 58, borderRadius: 16, backgroundColor: "#C8441A", flexDirection: "row", gap: 8, alignItems: "center", justifyContent: "center", marginTop: 6 },
    primaryText: { color: "#FFFFFF", fontSize: 16.5, fontWeight: "900" },
    label: { color: text, fontSize: 14.5, fontWeight: "800", marginTop: 8 },
    input: { minHeight: 54, borderRadius: 14, backgroundColor: card, borderWidth: 1, borderColor: border, paddingHorizontal: 16, color: text, fontSize: 16 },
    rowGap: { flexDirection: "row", gap: 10 },
    chips: { flexDirection: "row", gap: 8 },
    chip: { height: 46, paddingHorizontal: 20, borderRadius: 23, borderWidth: 1, borderColor: border, backgroundColor: card, alignItems: "center", justifyContent: "center" },
    chipOn: { backgroundColor: ink, borderColor: ink },
    chipText: { color: text, fontSize: 14.5, fontWeight: "800" },
    chipTextOn: { color: onInk },
    gpsBtn: { height: 54, borderRadius: 14, borderWidth: 1, borderColor: border, backgroundColor: card, flexDirection: "row", gap: 10, alignItems: "center", justifyContent: "center", marginTop: 6 },
    gpsText: { color: text, fontSize: 15, fontWeight: "800" },
    hint: { color: muted, fontSize: 12.5, lineHeight: 17 },
    switchRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingVertical: 8 },
    switchText: { color: text, fontSize: 15, fontWeight: "700" },
    error: { color: "#B91C1C", fontSize: 13.5, fontWeight: "700" },
  });
  return Object.assign(sheet, { _text: text, _muted: muted });
}
