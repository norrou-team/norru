import React, { useEffect, useMemo, useRef, useState } from "react";
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Linking,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { CameraView, useCameraPermissions } from "expo-camera";
import { Ionicons } from "@expo/vector-icons";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { apiPostJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";
import { openInvoicePdf } from "../../utils/invoice";
import { handoffShipment, markShipmentReady, scanShipment, type VendorShipmentView } from "../../api/delivery";

/**
 * Retrait en boutique côté vendeur :
 * 1. Scanner le QR Code du client (ou saisir son code à 6 chiffres)
 * 2. Vérifier : client, articles, paiement — avant toute remise
 * 3. Remettre la commande → statut « Retirée », facture PDF, notification et invitation à donner un avis
 */

type PickupPreview = {
  payment_id: string;
  boutique_id: number;
  status: string;
  expires_at?: string;
  paid: boolean;
  payment_method?: string;
  amount: number;
  currency: string;
  client: { name: string; phone?: string; email?: string; photo?: string };
  items: Array<{ name: string; qty: number; size?: string; color?: string; unit_price: number; image?: string | null }>;
};

type Step = "scan" | "checking" | "review" | "releasing" | "done";

function money(value: number, currency?: string) {
  const cur = String(currency || "CDF").toUpperCase();
  if (cur === "USD") return `${value.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} $`;
  if (cur === "EUR") return `${value.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €`;
  return `${value.toLocaleString("fr-FR", { maximumFractionDigits: 0 })} FC`;
}

export function PickupScanner({ visible, boutiqueId, onClose, onDone }: { visible: boolean; boutiqueId: number; onClose: () => void; onDone?: () => void }) {
  const { sessionId } = useAuth();
  const { mode } = useTheme();
  const insets = useSafeAreaInsets();
  const styles = useMemo(() => makeStyles(mode === "dark"), [mode]);
  const [permission, requestPermission] = useCameraPermissions();
  const [step, setStep] = useState<Step>("scan");
  const [code, setCode] = useState("");
  const [error, setError] = useState<string | null>(null);
  // QR d'une autre boutique : refus explicite (la commande ne peut être remise que par sa boutique).
  const [refusal, setRefusal] = useState<string | null>(null);
  const [warning, setWarning] = useState("");
  const [canRelease, setCanRelease] = useState(false);
  const [preview, setPreview] = useState<PickupPreview | null>(null);
  const [invoice, setInvoice] = useState<{ number: string; pdf_url?: string } | null>(null);
  const secretRef = useRef<{ mode: "qr" | "code"; qr?: string; code?: string } | null>(null);
  // Bon de remise d'une livraison (QR « NOURU_SHIPMENT ») : la boutique remet la commande à un livreur.
  const [shipment, setShipment] = useState<VendorShipmentView | null>(null);
  const [courierName, setCourierName] = useState("");
  const [courierPhone, setCourierPhone] = useState("");
  const [busy, setBusy] = useState(false);
  const [doneMessage, setDoneMessage] = useState("");
  const lockRef = useRef(false);

  useEffect(() => {
    if (!visible) return;
    setStep("scan");
    setCode("");
    setError(null);
    setRefusal(null);
    setWarning("");
    setPreview(null);
    setInvoice(null);
    setShipment(null);
    setCourierName("");
    setCourierPhone("");
    setDoneMessage("");
    lockRef.current = false;
    if (permission && !permission.granted && permission.canAskAgain) void requestPermission();
  }, [visible]);

  const check = async (input: { mode: "qr"; qr: string } | { mode: "code"; code: string }) => {
    if (lockRef.current) return;
    lockRef.current = true;
    setStep("checking");
    setError(null);
    setRefusal(null);
    secretRef.current = input;
    if (input.mode === "qr" && input.qr.includes("NOURU_SHIPMENT")) {
      const sr = await scanShipment(input.qr, sessionId);
      if (sr.ok && sr.data?.success && sr.data.shipment) {
        setShipment(sr.data.shipment);
        setCanRelease(!!sr.data.can_release);
        setWarning(sr.data.warning || "");
        setStep("review");
      } else {
        const msg = (sr.ok ? sr.data?.error : sr.error) || "QR Code non reconnu.";
        if (!sr.ok && sr.status === 403) setRefusal(msg); else setError(msg);
        setStep("scan");
        setTimeout(() => { lockRef.current = false; }, 1500);
      }
      return;
    }
    const res = await apiPostJson<{ success?: boolean; error?: string; can_release?: boolean; warning?: string; pickup?: PickupPreview }>(
      endpoints.commerce.storePickup.path,
      input.mode === "qr"
        ? { action: "preview_qr", qr_payload: input.qr, boutique_id: boutiqueId }
        : { action: "preview_code", code: input.code, boutique_id: boutiqueId },
      { sessionId, timeoutMs: 12000 }
    );
    if (res.ok && res.data?.success && res.data.pickup) {
      setPreview(res.data.pickup);
      setCanRelease(!!res.data.can_release);
      setWarning(res.data.warning || "");
      setStep("review");
    } else {
      const msg = (res.ok ? res.data?.error : res.error) || "Code non reconnu.";
      if (!res.ok && res.status === 403) setRefusal(msg); else setError(msg);
      setStep("scan");
      setTimeout(() => { lockRef.current = false; }, 1500);
    }
  };

  const release = async () => {
    if (!preview || !secretRef.current) return;
    setStep("releasing");
    const s = secretRef.current;
    const res = await apiPostJson<{ success?: boolean; error?: string; invoice?: { number: string; pdf_url?: string } }>(
      endpoints.commerce.storePickup.path,
      s.mode === "qr"
        ? { action: "validate_qr", qr_payload: s.qr }
        : { action: "validate_code", payment_id: preview.payment_id, boutique_id: preview.boutique_id, code: s.code },
      { sessionId, timeoutMs: 15000 }
    );
    if (res.ok && res.data?.success) {
      setInvoice(res.data.invoice ?? null);
      setStep("done");
      onDone?.();
    } else {
      setError((res.ok ? res.data?.error : res.error) || "Validation impossible.");
      setStep("review");
    }
  };

  const handOff = async () => {
    if (!shipment || !secretRef.current?.qr || busy) return;
    setBusy(true);
    setError(null);
    const res = await handoffShipment(secretRef.current.qr, { name: courierName.trim(), phone: courierPhone.trim() }, sessionId);
    setBusy(false);
    if (res.ok && res.data?.success) {
      setDoneMessage(res.data.message || "Remise enregistrée.");
      setStep("done");
      onDone?.();
    } else {
      setError((res.ok ? res.data?.error : res.error) || "Remise impossible.");
    }
  };

  const markReady = async () => {
    if (!shipment || busy) return;
    setBusy(true);
    setError(null);
    const res = await markShipmentReady(shipment.payment_id, shipment.boutique_id, sessionId);
    setBusy(false);
    if (res.ok && res.data?.success) {
      setShipment({ ...shipment, status: "READY", status_label: res.data.status_label || "Prête" });
      onDone?.();
    } else {
      setError((res.ok ? res.data?.error : res.error) || "Action impossible.");
    }
  };

  const restart = () => {
    setStep("scan");
    setShipment(null);
    setDoneMessage("");
    setPreview(null);
    setError(null);
    setRefusal(null);
    setCode("");
    lockRef.current = false;
  };

  return (
    <Modal visible={visible} animationType="slide" onRequestClose={onClose} statusBarTranslucent navigationBarTranslucent>
      <KeyboardAvoidingView behavior={Platform.OS === "ios" ? "padding" : undefined} style={[styles.root, { paddingTop: insets.top, paddingBottom: insets.bottom }]}>
        <View style={styles.bar}>
          <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={onClose} style={styles.barBtn} hitSlop={8}>
            <Text style={styles.barBtnText}>‹</Text>
          </Pressable>
          <Text style={styles.barTitle}>Scanner un QR Code</Text>
          <View style={styles.barBtn} />
        </View>

        {step === "scan" || step === "checking" ? (
          <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
            <Text style={styles.lead}>Scannez le QR Code de retrait du client, ou le bon de remise d'une commande à livrer.</Text>
            <View style={styles.cameraBox}>
              {permission?.granted ? (
                <CameraView
                  style={StyleSheet.absoluteFillObject}
                  facing="back"
                  barcodeScannerSettings={{ barcodeTypes: ["qr"] }}
                  onBarcodeScanned={step === "scan" ? ({ data }) => { if (data) void check({ mode: "qr", qr: String(data) }); } : undefined}
                />
              ) : (
                <View style={styles.cameraOff}>
                  <Text style={styles.cameraOffText}>L'accès à la caméra est nécessaire pour scanner.</Text>
                  <Pressable accessibilityRole="button" onPress={() => void (permission?.canAskAgain === false ? Linking.openSettings() : requestPermission())} style={styles.lightBtn}>
                    <Text style={styles.lightBtnText}>{permission?.canAskAgain === false ? "Ouvrir les réglages" : "Autoriser la caméra"}</Text>
                  </Pressable>
                </View>
              )}
              <View pointerEvents="none" style={styles.frame} />
              {step === "checking" ? (
                <View style={styles.checking}><ActivityIndicator color="#FFFFFF" /><Text style={styles.checkingText}>Vérification…</Text></View>
              ) : null}
            </View>

            {refusal ? (
              <View style={styles.refusal} accessibilityLiveRegion="polite">
                <View style={styles.refusalIcon}><Ionicons name="storefront-outline" size={18} color="#FFFFFF" /></View>
                <View style={{ flex: 1, gap: 3 }}>
                  <Text style={styles.refusalTitle}>Remise refusée</Text>
                  <Text style={styles.refusalText}>{refusal}</Text>
                </View>
              </View>
            ) : null}
            {error ? <Text style={styles.error}>{error}</Text> : null}

            <Text style={styles.orLabel}>ou saisissez le code du client</Text>
            <View style={styles.codeRow}>
              <TextInput
                value={code}
                onChangeText={(v) => setCode(v.replace(/\D/g, "").slice(0, 6))}
                placeholder="000000"
                placeholderTextColor={styles._muted}
                keyboardType="number-pad"
                maxLength={6}
                style={styles.codeInput}
              />
              <Pressable
                accessibilityRole="button"
                disabled={code.length !== 6 || step === "checking"}
                onPress={() => void check({ mode: "code", code })}
                style={[styles.darkBtn, { flex: 0, paddingHorizontal: 20 }, code.length !== 6 && { opacity: 0.4 }]}
              >
                <Text style={styles.darkBtnText}>Vérifier</Text>
              </Pressable>
            </View>
          </ScrollView>
        ) : null}

        {step === "review" && shipment ? (
          <>
            <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
              {warning ? (
                <View style={styles.warnBox}><Text style={styles.warnText}>{warning}</Text></View>
              ) : (
                <View style={styles.okBox}><Text style={styles.okText}>Commande payée · prête à être remise au livreur.</Text></View>
              )}
              <View style={styles.card}>
                <Text style={styles.cardTitle}>{`Commande #${shipment.payment_id}`}</Text>
                <View style={styles.sumRow}><Text style={styles.muted}>Statut</Text><Text style={styles.sumValue}>{shipment.status_label}</Text></View>
                <View style={styles.sumRow}><Text style={styles.muted}>Montant</Text><Text style={styles.sumValue}>{money(Number(shipment.amount || 0), shipment.currency)}</Text></View>
                <View style={styles.sumRow}><Text style={styles.muted}>Paiement</Text><Text style={[styles.sumValue, { color: shipment.paid ? "#15803D" : "#B91C1C" }]}>{shipment.paid ? `Payé · ${shipment.payment_method || ""}` : "Non payé"}</Text></View>
                {shipment.items.map((it, i) => (
                  <View key={`${it.name}-${i}`} style={styles.itemRow}>
                    {it.image ? <Image source={{ uri: it.image }} style={styles.itemThumb} /> : <View style={[styles.itemThumb, styles.itemThumbEmpty]}><Ionicons name="cube-outline" size={16} color={styles._muted} /></View>}
                    <Text style={styles.itemQty}>{`${it.qty}×`}</Text>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.itemName}>{it.name}</Text>
                      {it.size || it.color ? <Text style={styles.muted}>{[it.size, it.color].filter(Boolean).join(" · ")}</Text> : null}
                    </View>
                  </View>
                ))}
              </View>
              <View style={styles.card}>
                <Text style={styles.cardTitle}>Livraison</Text>
                <View style={styles.sumRow}><Text style={styles.muted}>Zone</Text><Text style={styles.sumValue}>{shipment.delivery.zone_label || "—"}</Text></View>
                {shipment.delivery.eta_label ? <View style={styles.sumRow}><Text style={styles.muted}>Délai annoncé</Text><Text style={styles.sumValue}>{shipment.delivery.eta_label}</Text></View> : null}
                <View style={styles.sumRow}><Text style={styles.muted}>Frais</Text><Text style={styles.sumValue}>{shipment.delivery.is_free ? "Offerts" : money(Number(shipment.delivery.fee || 0), shipment.currency)}</Text></View>
                <Text style={[styles.itemName, { marginTop: 4 }]}>{shipment.delivery.recipient_name || "Destinataire"}</Text>
                {shipment.delivery.recipient_phone ? (
                  <Pressable accessibilityRole="button" onPress={() => void Linking.openURL(`tel:${shipment.delivery.recipient_phone.replace(/\s/g, "")}`)}>
                    <Text style={[styles.muted, { textDecorationLine: "underline" }]}>{shipment.delivery.recipient_phone}</Text>
                  </Pressable>
                ) : null}
                <Text style={styles.itemName}>{shipment.delivery.address_line || "Adresse non renseignée"}</Text>
                {shipment.delivery.landmark ? <Text style={styles.muted}>{`Repère : ${shipment.delivery.landmark}`}</Text> : null}
                {shipment.delivery.instructions ? <Text style={styles.muted}>{`Instructions : ${shipment.delivery.instructions}`}</Text> : null}
                {shipment.delivery.latitude && shipment.delivery.longitude ? (
                  <Pressable
                    accessibilityRole="button"
                    onPress={() => void Linking.openURL(`https://www.google.com/maps/dir/?api=1&destination=${shipment.delivery.latitude},${shipment.delivery.longitude}`)}
                    style={[styles.lightBtn, { height: 46, marginTop: 6 }]}
                  >
                    <Text style={styles.lightBtnText}>Itinéraire vers le client</Text>
                  </Pressable>
                ) : null}
              </View>
              {canRelease ? (
                <View style={styles.card}>
                  <Text style={styles.cardTitle}>Livreur (optionnel)</Text>
                  <TextInput value={courierName} onChangeText={setCourierName} placeholder="Nom du livreur" placeholderTextColor={styles._muted} style={[styles.codeInput, { letterSpacing: 0, fontSize: 16, textAlign: "left", paddingHorizontal: 14 }]} />
                  <TextInput value={courierPhone} onChangeText={setCourierPhone} placeholder="Téléphone du livreur" placeholderTextColor={styles._muted} keyboardType="phone-pad" style={[styles.codeInput, { letterSpacing: 0, fontSize: 16, textAlign: "left", paddingHorizontal: 14 }]} />
                </View>
              ) : null}
              {error ? <Text style={styles.error}>{error}</Text> : null}
            </ScrollView>
            <View style={styles.footer}>
              <Pressable accessibilityRole="button" onPress={restart} style={[styles.lightBtn, { flex: 1, height: 50 }]}>
                <Text style={styles.lightBtnText}>Scanner à nouveau</Text>
              </Pressable>
              {canRelease && ["PAID", "PROCESSING"].includes(shipment.status) ? (
                <Pressable accessibilityRole="button" disabled={busy} onPress={() => void markReady()} style={[styles.lightBtn, { flex: 1, height: 50 }]}>
                  <Text style={styles.lightBtnText}>Marquer prête</Text>
                </Pressable>
              ) : null}
              <Pressable accessibilityRole="button" disabled={!canRelease || busy} onPress={() => void handOff()} style={[styles.darkBtn, !canRelease && { opacity: 0.35 }]}>
                {busy ? <ActivityIndicator color={styles._onInk} /> : <Text style={styles.darkBtnText}>Remettre au livreur</Text>}
              </Pressable>
            </View>
          </>
        ) : null}

        {(step === "review" || step === "releasing") && preview ? (
          <>
            <ScrollView contentContainerStyle={styles.content}>
              {warning ? (
                <View style={styles.warnBox}><Text style={styles.warnText}>{warning}</Text></View>
              ) : (
                <View style={styles.okBox}><Text style={styles.okText}>Ticket valide · vérifiez l'identité et les articles avant de remettre la commande.</Text></View>
              )}

              <View style={styles.card}>
                <View style={styles.clientRow}>
                  {preview.client.photo ? <Image source={{ uri: preview.client.photo }} style={styles.avatar} /> : <View style={styles.avatar}><Text style={styles.avatarText}>{(preview.client.name || "C").charAt(0).toUpperCase()}</Text></View>}
                  <View style={{ flex: 1, gap: 2 }}>
                    <Text style={styles.clientName}>{preview.client.name || "Client"}</Text>
                    <Text style={styles.muted}>{preview.client.phone || preview.client.email || "—"}</Text>
                  </View>
                  {preview.client.phone ? (
                    <Pressable accessibilityRole="button" onPress={() => void Linking.openURL(`tel:${String(preview.client.phone).replace(/\s/g, "")}`)} style={styles.lightBtn}>
                      <Text style={styles.lightBtnText}>Appeler</Text>
                    </Pressable>
                  ) : null}
                </View>
              </View>

              <View style={styles.card}>
                <Text style={styles.cardTitle}>{`Commande #${preview.payment_id}`}</Text>
                {preview.items.map((it, i) => (
                  <View key={`${it.name}-${i}`} style={styles.itemRow}>
                    {it.image ? <Image source={{ uri: it.image }} style={styles.itemThumb} /> : <View style={[styles.itemThumb, styles.itemThumbEmpty]}><Ionicons name="cube-outline" size={16} color={styles._muted} /></View>}
                    <Text style={styles.itemQty}>{`${it.qty}×`}</Text>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.itemName}>{it.name}</Text>
                      {it.size || it.color ? <Text style={styles.muted}>{[it.size, it.color].filter(Boolean).join(" · ")}</Text> : null}
                    </View>
                  </View>
                ))}
                <View style={styles.sumRow}>
                  <Text style={styles.muted}>Montant</Text>
                  <Text style={styles.sumValue}>{money(Number(preview.amount || 0), preview.currency)}</Text>
                </View>
                <View style={styles.sumRow}>
                  <Text style={styles.muted}>Paiement</Text>
                  <Text style={[styles.sumValue, { color: preview.paid ? "#15803D" : "#B91C1C" }]}>{preview.paid ? `Payé · ${preview.payment_method || ""}` : "Non payé"}</Text>
                </View>
              </View>

              {error ? <Text style={styles.error}>{error}</Text> : null}
            </ScrollView>
            <View style={styles.footer}>
              <Pressable accessibilityRole="button" onPress={restart} style={[styles.lightBtn, { flex: 1, height: 50 }]}>
                <Text style={styles.lightBtnText}>Scanner à nouveau</Text>
              </Pressable>
              <Pressable accessibilityRole="button" disabled={!canRelease || step === "releasing"} onPress={() => void release()} style={[styles.darkBtn, !canRelease && { opacity: 0.35 }]}>
                {step === "releasing" ? <ActivityIndicator color={styles._onInk} /> : <Text style={styles.darkBtnText}>Remettre la commande</Text>}
              </Pressable>
            </View>
          </>
        ) : null}

        {step === "done" ? (
          <View style={styles.doneBox}>
            <View style={styles.doneMark}><Text style={styles.doneMarkText}>✓</Text></View>
            <Text style={styles.doneTitle}>{shipment ? "Remise enregistrée" : "Commande remise"}</Text>
            <Text style={styles.doneText}>
              {shipment ? doneMessage : `Le retrait de la commande #${preview?.payment_id ?? ""} est validé. Le client a reçu une confirmation${invoice ? ` et sa facture ${invoice.number}` : ""}, ainsi qu'une invitation à donner son avis.`}
            </Text>
            {invoice?.pdf_url ? (
              <Pressable accessibilityRole="button" onPress={() => void openInvoicePdf(invoice.pdf_url)} style={[styles.lightBtn, { alignSelf: "stretch", height: 48 }]}>
                <Text style={styles.lightBtnText}>{`Voir la facture ${invoice.number}`}</Text>
              </Pressable>
            ) : null}
            <Pressable accessibilityRole="button" onPress={restart} style={[styles.darkBtn, { alignSelf: "stretch", flex: 0 }]}>
              <Text style={styles.darkBtnText}>Scanner un autre QR Code</Text>
            </Pressable>
            <Pressable accessibilityRole="button" onPress={onClose} hitSlop={8}>
              <Text style={styles.link}>Terminer</Text>
            </Pressable>
          </View>
        ) : null}
      </KeyboardAvoidingView>
    </Modal>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0F0F0F" : "#FFFFFF";
  const card = isDark ? "#181818" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.09)" : "#E5E3DE";
  const surface = isDark ? "rgba(255,255,255,0.05)" : "#F1F0ED";
  const text = isDark ? "#F5F5F4" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#6B6B6B";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  return {
    _muted: muted,
    _onInk: onInk,
    ...StyleSheet.create({
      root: { flex: 1, backgroundColor: bg },
      bar: { flexDirection: "row", alignItems: "center", height: 52, paddingHorizontal: 12, borderBottomWidth: 1, borderBottomColor: border },
      barBtn: { width: 40, height: 40, alignItems: "center", justifyContent: "center" },
      barBtnText: { color: text, fontSize: 30, lineHeight: 32 },
      barTitle: { flex: 1, textAlign: "center", color: text, fontSize: 16, fontWeight: "900" },
      content: { padding: 16, gap: 14 },
      lead: { color: text, fontSize: 14, fontWeight: "700", textAlign: "center" },
      cameraBox: { height: 300, borderRadius: 20, overflow: "hidden", backgroundColor: "#000000", alignItems: "center", justifyContent: "center" },
      cameraOff: { padding: 24, alignItems: "center", gap: 12 },
      cameraOffText: { color: "#FFFFFF", fontSize: 13, textAlign: "center" },
      frame: { position: "absolute", width: 200, height: 200, borderRadius: 18, borderWidth: 3, borderColor: "#C8441A" },
      checking: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(0,0,0,0.55)", alignItems: "center", justifyContent: "center", gap: 8 },
      checkingText: { color: "#FFFFFF", fontSize: 13, fontWeight: "800" },
      error: { color: "#B91C1C", fontSize: 13, fontWeight: "700", textAlign: "center" },
      refusal: { flexDirection: "row", gap: 10, padding: 12, borderRadius: 14, borderWidth: 1, borderColor: isDark ? "rgba(185,28,28,0.45)" : "#F1C9C9", backgroundColor: isDark ? "rgba(185,28,28,0.16)" : "#FDF2F2" },
      refusalIcon: { width: 34, height: 34, borderRadius: 17, backgroundColor: "#B91C1C", alignItems: "center", justifyContent: "center" },
      refusalTitle: { color: isDark ? "#FCA5A5" : "#991B1B", fontSize: 13.5, fontWeight: "900" },
      refusalText: { color: text, fontSize: 12.5, lineHeight: 18 },
      orLabel: { color: muted, fontSize: 12.5, textAlign: "center" },
      codeRow: { flexDirection: "row", gap: 10 },
      codeInput: { flex: 1, height: 52, borderRadius: 14, backgroundColor: surface, color: text, fontSize: 22, fontWeight: "900", letterSpacing: 6, textAlign: "center" },
      darkBtn: { flex: 1.4, height: 50, borderRadius: 14, backgroundColor: text, alignItems: "center", justifyContent: "center", paddingHorizontal: 14 },
      darkBtnText: { color: onInk, fontSize: 14.5, fontWeight: "900" },
      lightBtn: { height: 40, paddingHorizontal: 14, borderRadius: 12, borderWidth: 1, borderColor: border, backgroundColor: card, alignItems: "center", justifyContent: "center" },
      lightBtnText: { color: text, fontSize: 13, fontWeight: "800" },
      warnBox: { borderRadius: 14, backgroundColor: isDark ? "rgba(185,28,28,0.2)" : "#FBECEC", padding: 14 },
      warnText: { color: "#B91C1C", fontSize: 13, fontWeight: "800", lineHeight: 18 },
      okBox: { borderRadius: 14, backgroundColor: isDark ? "rgba(21,128,61,0.2)" : "#E8F5EC", padding: 14 },
      okText: { color: "#15803D", fontSize: 13, fontWeight: "800", lineHeight: 18 },
      card: { borderRadius: 16, borderWidth: 1, borderColor: border, backgroundColor: card, padding: 14, gap: 10 },
      clientRow: { flexDirection: "row", alignItems: "center", gap: 12 },
      avatar: { width: 52, height: 52, borderRadius: 26, backgroundColor: surface, alignItems: "center", justifyContent: "center", overflow: "hidden" },
      avatarText: { color: text, fontSize: 18, fontWeight: "900" },
      clientName: { color: text, fontSize: 16, fontWeight: "900" },
      muted: { color: muted, fontSize: 12.5 },
      cardTitle: { color: text, fontSize: 14, fontWeight: "900" },
      itemRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 6, borderTopWidth: 1, borderTopColor: border },
      itemThumb: { width: 44, height: 44, borderRadius: 8, backgroundColor: border },
      itemThumbEmpty: { alignItems: "center", justifyContent: "center" },
      itemQty: { color: text, fontSize: 14, fontWeight: "900", minWidth: 30 },
      itemName: { color: text, fontSize: 13.5, fontWeight: "700" },
      sumRow: { flexDirection: "row", justifyContent: "space-between", gap: 10 },
      sumValue: { color: text, fontSize: 13.5, fontWeight: "800" },
      footer: { flexDirection: "row", gap: 10, padding: 16, borderTopWidth: 1, borderTopColor: border },
      doneBox: { flex: 1, alignItems: "center", justifyContent: "center", padding: 24, gap: 14 },
      doneMark: { width: 72, height: 72, borderRadius: 36, backgroundColor: "#15803D", alignItems: "center", justifyContent: "center" },
      doneMarkText: { color: "#FFFFFF", fontSize: 34, fontWeight: "900" },
      doneTitle: { color: text, fontSize: 20, fontWeight: "900" },
      doneText: { color: muted, fontSize: 13.5, lineHeight: 20, textAlign: "center" },
      link: { color: text, fontSize: 13.5, fontWeight: "800", textDecorationLine: "underline", marginTop: 6 },
    }),
  };
}
