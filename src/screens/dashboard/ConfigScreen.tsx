import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import AsyncStorage from "@react-native-async-storage/async-storage";
import * as ImagePicker from "expo-image-picker";
import { ActivityIndicator, Alert, Image, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from "react-native";

import { useAuth } from "../../auth/AuthContext";
import { apiPostJson, apiPostMultipart } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { fetchAffiliateWallet, type AffiliateWalletDashboard } from "../../api/affiliateWallet";
import { resolvePhotoUri, VENDOR_FALLBACK_AVATAR } from "../../utils/userPhoto";
import { VButton, VCard, VChips, VField, VNotice, VRow, VSep, VSwitchRow, VTabs, useVendorUi } from "./vendorUi";

type Tab = "boutique" | "paiement" | "notif" | "compte";

const TABS: Array<{ key: Tab; label: string }> = [
  { key: "boutique", label: "Boutique" },
  { key: "paiement", label: "Paiement" },
  { key: "notif", label: "Alertes" },
  { key: "compte", label: "Compte" },
];

const PROVIDERS: Array<{ key: "mpesa" | "airtel_money" | "orange_money"; label: string }> = [
  { key: "mpesa", label: "M-Pesa" },
  { key: "airtel_money", label: "Airtel Money" },
  { key: "orange_money", label: "Orange Money" },
];

const NOTIF_KEY = "nouru.vendor.alerts";
const WALLET_CACHE = "nouru.vendor.walletCache";

export default function ConfigScreen() {
  const { p } = useVendorUi();
  const { user, profile, sessionId, refreshProfile, refreshMyBoutique } = useAuth();
  const [tab, setTab] = useState<Tab>("boutique");
  const [notice, setNotice] = useState<string | null>(null);

  const flash = useCallback((text: string) => {
    setNotice(text);
    setTimeout(() => setNotice((current) => (current === text ? null : current)), 3200);
  }, []);

  return (
    <View style={{ flex: 1, backgroundColor: p.bg }}>
      <ScrollView contentContainerStyle={st.scroll} showsVerticalScrollIndicator={false} keyboardShouldPersistTaps="handled">
        <VTabs items={TABS} value={tab} onChange={setTab} />
        {notice ? <VNotice text={notice} onPress={() => setNotice(null)} /> : null}
        {tab === "boutique" ? <BoutiqueTab user={user} profile={profile} sessionId={sessionId} flash={flash} refresh={async () => { await Promise.all([refreshProfile(), refreshMyBoutique()]); }} /> : null}
        {tab === "paiement" ? <PaymentTab sessionId={sessionId} flash={flash} /> : null}
        {tab === "notif" ? <AlertsTab /> : null}
        {tab === "compte" ? <AccountTab user={user} profile={profile} sessionId={sessionId} flash={flash} refresh={refreshProfile} /> : null}
      </ScrollView>
    </View>
  );
}

/* ─────────────────────────── Boutique ─────────────────────────── */

function BoutiqueTab({ user, profile, sessionId, flash, refresh }: { user: any; profile: any; sessionId?: string | null; flash: (t: string) => void; refresh: () => Promise<void> }) {
  const { p } = useVendorUi();
  const shop = profile?.vendor?.boutique ?? {};
  const [description, setDescription] = useState<string>(shop.description || "");
  const [email, setEmail] = useState<string>(shop.email || "");
  const [phone, setPhone] = useState<string>(shop.phone || "");
  const [address, setAddress] = useState<string>(shop.address || "");
  const [city, setCity] = useState<string>(shop.city || "");
  const [saving, setSaving] = useState(false);
  const [busy, setBusy] = useState<"logo" | "banner" | null>(null);

  // Les champs se remplissent dès que le profil arrive, sans écraser une saisie en cours.
  const [touched, setTouched] = useState(false);
  useEffect(() => {
    if (touched) return;
    setDescription(shop.description || "");
    setEmail(shop.email || "");
    setPhone(shop.phone || "");
    setAddress(shop.address || "");
    setCity(shop.city || "");
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [shop.description, shop.email, shop.phone, shop.address, shop.city]);

  const shopName = user?.nom_boutique || shop.name || "Ma boutique";
  const logo = resolvePhotoUri(shop.logo_url || shop.logo || user?.photo || profile?.photo, VENDOR_FALLBACK_AVATAR);
  const banner = shop.banner_url || "";
  const edit = (setter: (v: string) => void) => (v: string) => { setTouched(true); setter(v); };

  const changeBranding = async (target: "logo" | "banner") => {
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) { flash("Autorisez l'accès aux photos pour personnaliser la boutique."); return; }
    const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: "images", quality: 0.85, allowsEditing: true, aspect: target === "logo" ? [1, 1] : [16, 7] });
    if (result.canceled || !result.assets[0]) return;
    const asset = result.assets[0];
    const form = new FormData();
    form.append("boutique_id", String(user?.boutique_id || shop.id || 0));
    form.append("target", target);
    form.append("file", { uri: asset.uri, name: asset.fileName || `${target}-${Date.now()}.jpg`, type: asset.mimeType || "image/jpeg" } as any);
    setBusy(target);
    const res = await apiPostMultipart<{ success?: boolean; error?: string }>("/nouru_/app/api_php/api_vendor_branding.php", form, { sessionId, timeoutMs: 25000 });
    setBusy(null);
    if (!res.ok || !res.data?.success) { flash(res.ok ? res.data?.error || "Image non enregistrée." : res.error); return; }
    await refresh();
    flash(target === "logo" ? "Logo mis à jour." : "Bannière mise à jour.");
  };

  const save = async () => {
    setSaving(true);
    const res = await apiPostJson<{ success?: boolean; error?: string; message?: string }>(
      endpoints.profile.updateProfile.path,
      { action: "update_shop", description, email, phone, address, city },
      { sessionId, timeoutMs: 12000 }
    );
    setSaving(false);
    if (res.ok && res.data?.success) {
      setTouched(false);
      await refresh();
      flash("Boutique enregistrée.");
    } else flash(res.ok ? res.data?.error || "Enregistrement impossible." : res.error);
  };

  return (
    <>
      <View style={st.brand}>
        <Pressable accessibilityRole="button" accessibilityLabel="Changer la bannière" onPress={() => changeBranding("banner")} disabled={!!busy} style={[st.banner, { backgroundColor: p.card, borderColor: p.border }]}>
          {banner ? <Image source={{ uri: banner }} style={StyleSheet.absoluteFillObject} resizeMode="cover" /> : <Ionicons name="image-outline" size={30} color={p.muted} />}
          <View style={st.bannerTag}>
            {busy === "banner" ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name="camera-outline" size={16} color="#FFFFFF" />}
            <Text style={st.bannerTagText}>Bannière</Text>
          </View>
        </Pressable>
        <Pressable accessibilityRole="button" accessibilityLabel="Changer le logo" onPress={() => changeBranding("logo")} disabled={!!busy} style={[st.logoWrap, { borderColor: p.bg, backgroundColor: p.card }]}>
          <Image source={{ uri: logo }} style={StyleSheet.absoluteFillObject} />
          <View style={st.logoBadge}>{busy === "logo" ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name="camera" size={14} color="#FFFFFF" />}</View>
        </Pressable>
        <Text style={[st.shopName, { color: p.text }]} numberOfLines={1}>{shopName}</Text>
      </View>

      <VCard title="Informations publiques" hint="Ce que vos clients voient sur la page de votre boutique.">
        <VField label="Description" value={description} onChangeText={edit(setDescription)} multiline maxLength={255} placeholder="Présentez votre boutique en quelques mots" />
        <VField label="E-mail de contact" value={email} onChangeText={edit(setEmail)} keyboardType="email-address" autoCapitalize="none" />
        <VField label="Téléphone" value={phone} onChangeText={edit(setPhone)} keyboardType="phone-pad" />
        <VField label="Adresse" value={address} onChangeText={edit(setAddress)} />
        <VField label="Ville" value={city} onChangeText={edit(setCity)} />
        <VButton label="Enregistrer" onPress={save} busy={saving} />
      </VCard>
    </>
  );
}

/* ─────────────────────────── Paiement ─────────────────────────── */

function PaymentTab({ sessionId, flash }: { sessionId?: string | null; flash: (t: string) => void }) {
  const { p, ui } = useVendorUi();
  const [data, setData] = useState<AffiliateWalletDashboard | null>(null);
  const [loading, setLoading] = useState(false);
  const [open, setOpen] = useState(false);
  const [provider, setProvider] = useState<"mpesa" | "airtel_money" | "orange_money">("mpesa");
  const [phone, setPhone] = useState("");
  const [amount, setAmount] = useState("");
  const [sending, setSending] = useState(false);

  const load = useCallback(async () => {
    if (!sessionId) return;
    setLoading(true);
    const res = await fetchAffiliateWallet({ sessionId, timeoutMs: 9000 });
    setLoading(false);
    if (res.ok && res.data?.success) {
      setData(res.data);
      void AsyncStorage.setItem(WALLET_CACHE, JSON.stringify(res.data)).catch(() => undefined);
    }
  }, [sessionId]);

  // Affichage immédiat depuis la mémoire de l'appareil, puis mise à jour en arrière-plan.
  useEffect(() => {
    let alive = true;
    AsyncStorage.getItem(WALLET_CACHE).then((raw) => { if (alive && raw) { try { setData(JSON.parse(raw)); } catch { /* cache illisible */ } } }).catch(() => undefined);
    void load();
    return () => { alive = false; };
  }, [load]);

  const wallet = data?.wallets?.find((w) => w.currency === "CDF") || data?.wallets?.[0];
  const available = Number(wallet?.available_balance || 0);
  const pending = Number(wallet?.pending_balance || 0);
  const cur = wallet?.currency || "CDF";
  const fmt = (n: number) => `${n.toLocaleString("fr-FR", { maximumFractionDigits: 0 })} ${cur === "CDF" ? "FC" : cur}`;
  const walletOn = data?.wallet_enabled !== false;

  const withdraw = async () => {
    const value = Number(amount.replace(",", "."));
    if (!phone.trim() || !Number.isFinite(value) || value <= 0) { flash("Indiquez un numéro et un montant valides."); return; }
    setSending(true);
    const res = await apiPostJson<{ success?: boolean; error?: string; message?: string }>(
      endpoints.commerce.affiliateWallet.path,
      { action: "request_withdrawal", provider, phone, amount: value, currency: cur },
      { sessionId, timeoutMs: 12000 }
    );
    setSending(false);
    if (res.ok && res.data?.success) {
      setOpen(false);
      setAmount("");
      flash(res.data.message || "Demande de retrait envoyée.");
      void load();
    } else flash(res.ok ? res.data?.error || "Retrait impossible." : res.error);
  };

  const withdrawals = (data?.withdrawals ?? []) as Array<Record<string, any>>;

  return (
    <>
      <View style={[st.balance, { backgroundColor: p.ink }]}>
        <Text style={[st.balanceLabel, { color: p.isDark ? "#525252" : "#A3A3A3" }]}>Solde disponible</Text>
        <Text style={[st.balanceValue, { color: p.onInk }]}>{fmt(available)}</Text>
        <Text style={[st.balanceSub, { color: p.isDark ? "#525252" : "#A3A3A3" }]}>{pending > 0 ? `${fmt(pending)} en attente de confirmation` : "Aucun montant en attente"}</Text>
        <Pressable accessibilityRole="button" onPress={() => (walletOn ? setOpen((v) => !v) : flash("Votre wallet est désactivé dans votre profil."))} style={[st.balanceBtn, { backgroundColor: p.accent }]}>
          <Ionicons name="cash-outline" size={18} color="#FFFFFF" />
          <Text style={st.balanceBtnText}>{open ? "Fermer" : "Retirer mes gains"}</Text>
        </Pressable>
      </View>

      {open ? (
        <VCard title="Retirer par Mobile Money">
          <VChips items={PROVIDERS} value={provider} onChange={setProvider} />
          <VField label="Numéro Mobile Money" value={phone} onChangeText={setPhone} keyboardType="phone-pad" placeholder="+243 …" />
          <VField label={`Montant (${cur === "CDF" ? "FC" : cur})`} value={amount} onChangeText={setAmount} keyboardType="decimal-pad" hint={`Disponible : ${fmt(available)}`} />
          <VButton label="Envoyer la demande" onPress={withdraw} busy={sending} />
        </VCard>
      ) : null}

      <VCard title="Derniers retraits">
        {loading && withdrawals.length === 0 ? <ActivityIndicator color={p.accent} /> : null}
        {!loading && withdrawals.length === 0 ? <Text style={ui.hint}>Aucun retrait pour le moment.</Text> : null}
        {withdrawals.slice(0, 8).map((w, i) => (
          <View key={String(w.id ?? i)}>
            {i > 0 ? <VSep /> : null}
            <View style={[ui.row, { minHeight: 60 }]}>
              <View style={{ flex: 1 }}>
                <Text style={ui.rowText}>{Number(w.amount || 0).toLocaleString("fr-FR")} {String(w.currency || "CDF") === "CDF" ? "FC" : w.currency}</Text>
                <Text style={ui.hint}>{String(w.provider || "").replace("_", " ")} · {String(w.created_at || "").slice(0, 10)}</Text>
              </View>
              <Text style={[ui.rowValue, { color: w.status === "paid" || w.status === "approved" ? p.ok : w.status === "rejected" ? p.danger : p.muted, fontWeight: "800" }]}>{statusLabel(String(w.status || ""))}</Text>
            </View>
          </View>
        ))}
      </VCard>
    </>
  );
}

function statusLabel(s: string) {
  return ({ pending: "En attente", approved: "Validé", paid: "Payé", rejected: "Refusé", failed: "Échoué" } as Record<string, string>)[s] || s || "—";
}

/* ─────────────────────────── Alertes ─────────────────────────── */

const ALERTS: Array<{ key: string; title: string; sub: string; def: boolean }> = [
  { key: "order", title: "Nouvelle commande", sub: "Dès qu'un client commande chez vous", def: true },
  { key: "stock", title: "Stock bas", sub: "Quand un produit passe sous 5 unités", def: true },
  { key: "review", title: "Nouvel avis", sub: "Quand un client note un produit", def: true },
  { key: "message", title: "Messages clients", sub: "Questions reçues dans la messagerie", def: true },
];

function AlertsTab() {
  const [prefs, setPrefs] = useState<Record<string, boolean>>({});
  useEffect(() => {
    AsyncStorage.getItem(NOTIF_KEY).then((raw) => { if (raw) { try { setPrefs(JSON.parse(raw)); } catch { /* ignoré */ } } }).catch(() => undefined);
  }, []);
  const set = (key: string, value: boolean) => {
    const next = { ...prefs, [key]: value };
    setPrefs(next);
    void AsyncStorage.setItem(NOTIF_KEY, JSON.stringify(next)).catch(() => undefined);
  };
  return (
    <VCard title="Alertes" hint="Choisissez ce qui doit vous prévenir sur cet appareil.">
      {ALERTS.map((a, i) => (
        <View key={a.key}>
          {i > 0 ? <VSep /> : null}
          <VSwitchRow title={a.title} sub={a.sub} value={prefs[a.key] ?? a.def} onChange={(v) => set(a.key, v)} />
        </View>
      ))}
    </VCard>
  );
}

/* ─────────────────────────── Compte & sécurité ─────────────────────────── */

function AccountTab({ user, profile, sessionId, flash, refresh }: { user: any; profile: any; sessionId?: string | null; flash: (t: string) => void; refresh: () => Promise<void> }) {
  const { ui } = useVendorUi();
  const { biometricAvailable, biometricEnabled, enableBiometric, disableBiometric, logout } = useAuth();
  const [name, setName] = useState<string>(profile?.full_name || profile?.display_name || user?.name || "");
  const [phone, setPhone] = useState<string>(profile?.phone || user?.phone || "");
  const [saving, setSaving] = useState(false);
  const [pwOpen, setPwOpen] = useState(false);
  const [cur, setCur] = useState("");
  const [next, setNext] = useState("");
  const [confirm, setConfirm] = useState("");
  const [pwBusy, setPwBusy] = useState(false);
  const email = profile?.email || user?.email || "";
  const sessions: Array<{ device: string; current: boolean; when: string }> = Array.isArray(profile?.sessions)
    ? profile.sessions.slice(0, 4).map((s: any) => ({ device: s.device_name || s.device || s.os || "Appareil", current: Boolean(s.current || s.is_current), when: String(s.last_activity || s.created_at || "") }))
    : [];

  const saveAccount = async () => {
    setSaving(true);
    const res = await apiPostJson<{ success?: boolean; error?: string }>(endpoints.profile.updateProfile.path, { action: "update_account", display_name: name, phone }, { sessionId, timeoutMs: 12000 });
    setSaving(false);
    if (res.ok && res.data?.success) { await refresh(); flash("Compte mis à jour."); }
    else flash(res.ok ? res.data?.error || "Enregistrement impossible." : res.error);
  };

  const changePassword = async () => {
    if (next.length < 6) { flash("Le nouveau mot de passe doit contenir au moins 6 caractères."); return; }
    if (next !== confirm) { flash("Les deux mots de passe ne correspondent pas."); return; }
    setPwBusy(true);
    const res = await apiPostJson<{ success?: boolean; error?: string }>(endpoints.profile.updateProfile.path, { action: "change_password", cur_password: cur, new_password: next }, { sessionId, timeoutMs: 12000 });
    setPwBusy(false);
    if (res.ok && res.data?.success) { setPwOpen(false); setCur(""); setNext(""); setConfirm(""); flash("Mot de passe modifié."); }
    else flash(res.ok ? res.data?.error || "Modification impossible." : res.error);
  };

  const toggleBiometric = async (value: boolean) => {
    const res = value ? await enableBiometric() : await disableBiometric();
    if (!res.ok) flash(res.error || "Réglage impossible sur cet appareil.");
  };

  const confirmLogout = () => {
    Alert.alert("Se déconnecter ?", "Vous devrez saisir à nouveau vos identifiants.", [
      { text: "Annuler", style: "cancel" },
      { text: "Se déconnecter", style: "destructive", onPress: () => void logout() },
    ]);
  };

  return (
    <>
      <VCard title="Mes informations">
        <VField label="Nom" value={name} onChangeText={setName} />
        <VField label="Téléphone" value={phone} onChangeText={setPhone} keyboardType="phone-pad" />
        <VField label="E-mail de connexion" value={email} editable={false} hint="L'e-mail de connexion ne peut pas être modifié ici." />
        <VButton label="Enregistrer" onPress={saveAccount} busy={saving} />
      </VCard>

      <VCard title="Sécurité">
        {biometricAvailable ? <VSwitchRow title="Connexion par empreinte" sub="Déverrouillez l'app sans mot de passe" value={biometricEnabled} onChange={toggleBiometric} /> : null}
        {biometricAvailable ? <VSep /> : null}
        <VRow icon="key-outline" label="Changer mon mot de passe" onPress={() => setPwOpen((v) => !v)} />
        {pwOpen ? (
          <View style={{ gap: 12 }}>
            <VField label="Mot de passe actuel" value={cur} onChangeText={setCur} secureTextEntry autoCapitalize="none" />
            <VField label="Nouveau mot de passe" value={next} onChangeText={setNext} secureTextEntry autoCapitalize="none" />
            <VField label="Confirmer" value={confirm} onChangeText={setConfirm} secureTextEntry autoCapitalize="none" />
            <VButton label="Modifier le mot de passe" onPress={changePassword} busy={pwBusy} />
          </View>
        ) : null}
      </VCard>

      {sessions.length > 0 ? (
        <VCard title="Appareils connectés">
          {sessions.map((s, i) => (
            <View key={i}>
              {i > 0 ? <VSep /> : null}
              <View style={ui.row}>
                <Ionicons name={s.current ? "phone-portrait-outline" : "laptop-outline"} size={22} color="#A3A3A3" />
                <View style={{ flex: 1 }}>
                  <Text style={ui.rowText}>{s.device}</Text>
                  {s.when ? <Text style={ui.hint}>{s.when}</Text> : null}
                </View>
                {s.current ? <Text style={[ui.rowValue, { fontWeight: "800" }]}>Cet appareil</Text> : null}
              </View>
            </View>
          ))}
        </VCard>
      ) : null}

      <VButton label="Se déconnecter" kind="danger" icon="log-out-outline" onPress={confirmLogout} />
    </>
  );
}

const st = StyleSheet.create({
  scroll: { padding: 12, gap: 10, paddingBottom: 110 },
  brand: { gap: 0 },
  banner: { height: 110, borderRadius: 14, overflow: "hidden", alignItems: "center", justifyContent: "center", borderWidth: 1 },
  bannerTag: { position: "absolute", right: 8, bottom: 8, flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 10, height: 28, borderRadius: 14, backgroundColor: "rgba(10,10,10,0.7)" },
  bannerTagText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "800" },
  logoWrap: { width: 64, height: 64, borderRadius: 18, overflow: "hidden", borderWidth: 3, marginTop: -32, marginLeft: 12 },
  logoBadge: { position: "absolute", right: 0, bottom: 0, width: 22, height: 22, borderTopLeftRadius: 10, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  shopName: { fontSize: 16, fontWeight: "900", marginTop: 6, marginLeft: 12 },
  balance: { borderRadius: 14, padding: 14, gap: 4 },
  balanceLabel: { fontSize: 12, fontWeight: "700" },
  balanceValue: { fontSize: 24, fontWeight: "900", letterSpacing: -0.4 },
  balanceSub: { fontSize: 11.5 },
  balanceBtn: { marginTop: 8, height: 42, borderRadius: 21, flexDirection: "row", gap: 7, alignItems: "center", justifyContent: "center" },
  balanceBtnText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
});
