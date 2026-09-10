import React, { useMemo, useState } from "react";
import {
  KeyboardAvoidingView,
  Platform,
  Pressable,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { Picker } from "@react-native-picker/picker";

import { colors } from "../theme/colors";
import { useAuth } from "../auth/AuthContext";

type Mode = "login" | "signup";
type Role = "client" | "fournisseur";

const SHOP_TYPES = [
  "Mode",
  "Beauté & Bien-être",
  "Électronique",
  "Bébés & Enfants",
  "Maison",
  "Sports & Loisirs",
  "Alimentation",
  "Informatique",
] as const;

function SelectField<T extends string>(props: {
  label: string;
  value: T | "";
  onValueChange: (value: T | "") => void;
  placeholder: string;
  items: readonly T[];
}) {
  return (
    <View style={styles.fieldWrap}>
      <Text style={styles.fieldLabel}>{props.label}</Text>
      <View style={styles.pickerWrap}>
        <Picker
          selectedValue={props.value}
          onValueChange={(v) => props.onValueChange(v as T | "")}
        >
          <Picker.Item label={props.placeholder} value={""} />
          {props.items.map((item) => (
            <Picker.Item key={item} label={item} value={item} />
          ))}
        </Picker>
      </View>
    </View>
  );
}

export default function AuthScreen() {
  const { login, loading } = useAuth();
  const [mode, setMode] = useState<Mode>("login");
  const [message, setMessage] = useState<{ type: "success" | "error"; text: string } | null>(null);

  // login
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");

  // signup
  const [fullName, setFullName] = useState("");
  const [phone, setPhone] = useState("");
  const [country, setCountry] = useState("RDC");
  const [password2, setPassword2] = useState("");
  const [role, setRole] = useState<Role>("client");
  const [acceptedPolicy, setAcceptedPolicy] = useState(false);

  // fournisseur
  const [shopHandle, setShopHandle] = useState("");
  const [shopType, setShopType] = useState<(typeof SHOP_TYPES)[number] | "">("");
  const [shopDescription, setShopDescription] = useState("");
  const [shopAddress, setShopAddress] = useState("");

  const title = mode === "login" ? "Connexion" : "S'enregistrer";
  const subtitle = mode === "login" ? "Accédez à votre compte" : "Créez un nouveau compte";

  const canSubmit = useMemo(() => {
    if (mode === "login") return email.trim().length > 0 && password.length > 0;
    // signup minimal
    if (!fullName.trim() || !email.trim() || !phone.trim() || !country.trim()) return false;
    if (!password.trim() || !password2.trim()) return false;
    if (password !== password2) return false;
    if (!acceptedPolicy) return false;
    if (role === "fournisseur") {
      if (!shopHandle.trim() || !shopType.trim() || !shopDescription.trim()) return false;
    }
    return true;
  }, [acceptedPolicy, country, email, fullName, mode, password, password2, phone, role, shopDescription, shopHandle, shopType]);

  const submit = async () => {
    setMessage(null);

    if (!canSubmit) {
      setMessage({ type: "error", text: "Veuillez remplir correctement tous les champs." });
      return;
    }

    if (mode === "login") {
      const res = await login(email.trim(), password);
      if (!res.ok) {
        setMessage({ type: "error", text: res.error || "Connexion impossible" });
        return;
      }
      setMessage({ type: "success", text: "Connexion réussie." });
      return;
    }

    // Signup: UI only for now (backend already exists in PHP, can be wired next).
    if (password !== password2) {
      setMessage({ type: "error", text: "Les mots de passe ne correspondent pas." });
      return;
    }

    setMessage({
      type: "success",
      text: "Inscription: à brancher sur l'API PHP (création compte + email de vérification).",
    });
  };

  const socialLogin = () => {
    // UI ready: l'intégration réelle demandera la config OAuth.
    setMessage({
      type: "success",
      text: "Google: prêt à connecter (OAuth à configurer).",
    });
  };

  return (
    <SafeAreaView style={styles.safe}>
      <View style={styles.headerTop}>
        <Text numberOfLines={1} style={styles.welcomeMsg}>
          Bienvenue sur Nouru – achetez, vendez, et profitez des meilleures offres.
        </Text>
      </View>

      <View style={styles.headerMiddle}>
        <View style={styles.headerRow}>
          <View style={styles.brandWrap}>
            <Text style={styles.brand}>Nouru</Text>
            <Text style={styles.brandSub}>Compte</Text>
          </View>

          <View style={styles.headerRight}>
            <View style={styles.headerChip}>
              <Ionicons name="shield-checkmark-outline" size={16} color={colors.textOnDark} />
              <Text style={styles.headerChipText}>Sécurisé</Text>
            </View>
          </View>
        </View>
      </View>

      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === "ios" ? "padding" : undefined}
      >
        <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
          <View style={styles.segmentWrap}>
            <Pressable
              accessibilityRole="button"
              onPress={() => setMode("login")}
              style={[styles.segmentBtn, mode === "login" ? styles.segmentBtnActive : styles.segmentBtnInactive]}
            >
              <Ionicons
                name="log-in-outline"
                size={18}
                color={mode === "login" ? colors.textOnDark : colors.text}
              />
              <Text style={[styles.segmentText, mode === "login" ? styles.segmentTextActive : styles.segmentTextInactive]}>
                Connexion
              </Text>
            </Pressable>
            <Pressable
              accessibilityRole="button"
              onPress={() => setMode("signup")}
              style={[styles.segmentBtn, mode === "signup" ? styles.segmentBtnActive : styles.segmentBtnInactive]}
            >
              <Ionicons
                name="person-add-outline"
                size={18}
                color={mode === "signup" ? colors.textOnDark : colors.text}
              />
              <Text style={[styles.segmentText, mode === "signup" ? styles.segmentTextActive : styles.segmentTextInactive]}>
                S'enregistrer
              </Text>
            </Pressable>
          </View>

          <View style={styles.card}>
            <View style={styles.cardHeaderRow}>
              <View>
                <Text style={styles.cardTitle}>{title}</Text>
                <Text style={styles.cardSubtitle}>{subtitle}</Text>
              </View>
              <View style={styles.cardBadge}>
                <Ionicons name="lock-closed-outline" size={14} color={colors.textOnDark} />
                <Text style={styles.cardBadgeText}>SSL</Text>
              </View>
            </View>

            {message ? (
              <View
                style={[
                  styles.alert,
                  message.type === "success" ? styles.alertSuccess : styles.alertError,
                ]}
              >
                <Ionicons
                  name={message.type === "success" ? "checkmark-circle-outline" : "alert-circle-outline"}
                  size={18}
                  color={colors.primary}
                />
                <Text
                  style={[
                    styles.alertText,
                    message.type === "success" ? styles.alertTextSuccess : styles.alertTextError,
                  ]}
                >
                  {message.text}
                </Text>
              </View>
            ) : null}

            {mode === "login" ? (
              <View style={styles.form}>
                <Field
                  label="Adresse e-mail"
                  value={email}
                  onChangeText={setEmail}
                  placeholder="ex: nom@email.com"
                  iconName="mail-outline"
                  keyboardType="email-address"
                />
                <Field
                  label="Mot de passe"
                  value={password}
                  onChangeText={setPassword}
                  placeholder="Votre mot de passe"
                  secureTextEntry
                  iconName="key-outline"
                />

                <Pressable
                  accessibilityRole="button"
                  onPress={() => setMessage({ type: "success", text: "Reset mot de passe: à brancher." })}
                  style={styles.forgotWrap}
                >
                  <Text style={styles.forgotText}>Mot de passe oublié ?</Text>
                </Pressable>

                <Pressable
                  accessibilityRole="button"
                  onPress={submit}
                  disabled={!canSubmit || loading}
                  style={[styles.primaryBtn, !canSubmit || loading ? styles.primaryBtnDisabled : null]}
                >
                  <Text style={styles.primaryBtnText}>{loading ? "Connexion…" : "Se connecter"}</Text>
                </Pressable>

                <View style={styles.dividerRow}>
                  <View style={styles.dividerLine} />
                  <Text style={styles.dividerText}>OU</Text>
                  <View style={styles.dividerLine} />
                </View>

                <View style={styles.socialRow}>
                  <Pressable
                    accessibilityRole="button"
                    style={[styles.socialBtn, styles.socialBtnGoogle]}
                    onPress={socialLogin}
                  >
                    <Ionicons name="logo-google" size={18} color={colors.text} />
                    <Text numberOfLines={1} style={styles.socialText}>Google</Text>
                  </Pressable>
                </View>

                <Pressable accessibilityRole="button" onPress={() => setMode("signup")}> 
                  <Text style={styles.switchText}>
                    Pas de compte ? <Text style={styles.switchTextStrong}>Créer un compte</Text>
                  </Text>
                </Pressable>
              </View>
            ) : (
              <View style={styles.form}>
                <Field label="Nom complet" value={fullName} onChangeText={setFullName} placeholder="Votre nom" />
                <Field label="Adresse e-mail" value={email} onChangeText={setEmail} placeholder="ex: nom@email.com" />
                <Field label="Téléphone" value={phone} onChangeText={setPhone} placeholder="ex: +243XXXXXXXXX" />
                <Field label="Pays" value={country} onChangeText={setCountry} placeholder="RDC" />
                <Field
                  label="Mot de passe"
                  value={password}
                  onChangeText={setPassword}
                  placeholder="Choisissez un mot de passe"
                  secureTextEntry
                />
                <Field
                  label="Confirmer le mot de passe"
                  value={password2}
                  onChangeText={setPassword2}
                  placeholder="Confirmez le mot de passe"
                  secureTextEntry
                />

                {role === "fournisseur" ? (
                  <View style={styles.vendorBox}>
                    <Text style={styles.vendorTitle}>Informations boutique</Text>
                    <Field
                      label="Nom boutique"
                      value={shopHandle}
                      onChangeText={setShopHandle}
                      placeholder="ex: @ma_boutique"
                    />

                    <SelectField
                      label="Type boutique"
                      value={shopType}
                      onValueChange={(v) => setShopType(v)}
                      placeholder="Sélectionnez un type"
                      items={SHOP_TYPES}
                    />

                    <Field
                      label="Adresse"
                      value={shopAddress}
                      onChangeText={setShopAddress}
                      placeholder="Adresse physique (optionnel)"
                    />
                    <Field
                      label="Description"
                      value={shopDescription}
                      onChangeText={setShopDescription}
                      placeholder="Décrivez la boutique (min 150 caractères sur le site)"
                      multiline
                    />
                  </View>
                ) : null}

                <Pressable
                  accessibilityRole="button"
                  style={styles.policyRow}
                  onPress={() => setAcceptedPolicy((v) => !v)}
                >
                  <View style={[styles.checkbox, acceptedPolicy ? styles.checkboxChecked : styles.checkboxEmpty]}>
                    {acceptedPolicy ? <Ionicons name="checkmark" size={14} color={colors.textOnDark} /> : null}
                  </View>
                  <Text style={styles.policyText}>
                    J'accepte la <Text style={styles.policyLink}>politique de confidentialité</Text>
                  </Text>
                </Pressable>

                <View style={styles.roleRow}>
                  <Pressable
                    accessibilityRole="button"
                    onPress={() => setRole("client")}
                    style={[styles.roleBtn, role === "client" ? styles.roleBtnActive : styles.roleBtnInactive]}
                  >
                    <Ionicons name="person-outline" size={16} color={role === "client" ? colors.textOnDark : colors.text} />
                    <Text style={[styles.roleText, role === "client" ? styles.roleTextActive : styles.roleTextInactive]}>
                      Client
                    </Text>
                  </Pressable>
                  <Pressable
                    accessibilityRole="button"
                    onPress={() => setRole("fournisseur")}
                    style={[styles.roleBtn, role === "fournisseur" ? styles.roleBtnActive : styles.roleBtnInactive]}
                  >
                    <Ionicons
                      name="storefront-outline"
                      size={16}
                      color={role === "fournisseur" ? colors.textOnDark : colors.text}
                    />
                    <Text
                      style={[
                        styles.roleText,
                        role === "fournisseur" ? styles.roleTextActive : styles.roleTextInactive,
                      ]}
                    >
                      Fournisseur
                    </Text>
                  </Pressable>
                </View>

                <Pressable
                  accessibilityRole="button"
                  onPress={submit}
                  disabled={!canSubmit}
                  style={[styles.primaryBtn, !canSubmit ? styles.primaryBtnDisabled : null]}
                >
                  <Text style={styles.primaryBtnText}>Créer mon compte</Text>
                </Pressable>

                <View style={styles.dividerRow}>
                  <View style={styles.dividerLine} />
                  <Text style={styles.dividerText}>OU</Text>
                  <View style={styles.dividerLine} />
                </View>

                <View style={styles.socialRow}>
                  <Pressable
                    accessibilityRole="button"
                    style={[styles.socialBtn, styles.socialBtnGoogle]}
                    onPress={socialLogin}
                  >
                    <Ionicons name="logo-google" size={18} color={colors.text} />
                    <Text numberOfLines={1} style={styles.socialText}>Google</Text>
                  </Pressable>
                </View>

                <Pressable accessibilityRole="button" onPress={() => setMode("login")}> 
                  <Text style={styles.switchText}>
                    Vous avez déjà un compte ? <Text style={styles.switchTextStrong}>Se connecter</Text>
                  </Text>
                </Pressable>
              </View>
            )}
          </View>

          <View style={styles.footerSpace} />
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

type FieldProps = {
  label: string;
  value: string;
  onChangeText: (v: string) => void;
  placeholder?: string;
  secureTextEntry?: boolean;
  multiline?: boolean;
  iconName?: keyof typeof Ionicons.glyphMap;
  keyboardType?: "default" | "email-address" | "numeric" | "phone-pad";
};

function Field({
  label,
  value,
  onChangeText,
  placeholder,
  secureTextEntry,
  multiline,
  iconName,
  keyboardType,
}: FieldProps) {
  return (
    <View style={styles.fieldWrap}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <View style={styles.inputRow}>
        {iconName ? (
          <View style={styles.inputIcon}>
            <Ionicons name={iconName} size={18} color={colors.textMuted} />
          </View>
        ) : null}
        <TextInput
          value={value}
          onChangeText={onChangeText}
          placeholder={placeholder}
          placeholderTextColor={"rgba(17,17,17,0.45)"}
          secureTextEntry={secureTextEntry}
          autoCapitalize="none"
          autoCorrect={false}
          multiline={multiline}
          keyboardType={keyboardType}
          style={[styles.fieldInput, multiline ? styles.fieldInputMultiline : null]}
        />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  safe: { flex: 1, backgroundColor: colors.bg },

  headerTop: {
    backgroundColor: colors.headerTop,
    paddingHorizontal: 16,
    paddingVertical: 10,
  },
  welcomeMsg: {
    color: colors.textMutedOnDark,
    fontSize: 12,
  },
  headerMiddle: {
    backgroundColor: colors.headerMiddle,
    paddingHorizontal: 16,
    paddingTop: 14,
    paddingBottom: 14,
  },
  headerRow: { flexDirection: "row", alignItems: "center" },
  brandWrap: { gap: 2 },
  brand: { color: colors.textOnDark, fontSize: 18, fontWeight: "900" },
  brandSub: { color: "rgba(255,255,255,0.75)", fontWeight: "700" },
  headerRight: { marginLeft: "auto" },
  headerChip: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.18)",
    backgroundColor: "rgba(255,255,255,0.06)",
  },
  headerChipText: { color: colors.textOnDark, fontWeight: "800", fontSize: 12 },

  content: { paddingHorizontal: 16, paddingTop: 16, paddingBottom: 24 },

  segmentWrap: {
    flexDirection: "row",
    gap: 10,
    padding: 6,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: "#FAFAFA",
    marginBottom: 12,
  },
  segmentBtn: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
    paddingVertical: 12,
    borderRadius: 14,
  },
  segmentBtnActive: { backgroundColor: colors.headerMiddle },
  segmentBtnInactive: { backgroundColor: "transparent" },
  segmentText: { fontWeight: "900", fontSize: 13 },
  segmentTextActive: { color: colors.textOnDark },
  segmentTextInactive: { color: colors.text },

  card: {
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 16,
    padding: 14,
  },
  cardHeaderRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  cardBadge: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderRadius: 999,
    backgroundColor: colors.headerMiddle,
  },
  cardBadgeText: { color: colors.textOnDark, fontWeight: "900", fontSize: 12 },
  cardTitle: { fontSize: 16, fontWeight: "900", color: colors.text, marginBottom: 4 },
  cardSubtitle: { color: colors.textMuted, marginBottom: 12 },

  alert: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    padding: 12,
    borderRadius: 12,
    borderWidth: 1,
    marginBottom: 12,
  },
  alertSuccess: { backgroundColor: "rgba(244,68,44,0.08)", borderColor: "rgba(244,68,44,0.22)" },
  alertError: { backgroundColor: "rgba(244,68,44,0.06)", borderColor: "rgba(244,68,44,0.18)" },
  alertText: { flex: 1, fontWeight: "700" },
  alertTextSuccess: { color: colors.text },
  alertTextError: { color: colors.text },

  form: { gap: 12 },
  fieldWrap: { gap: 8 },
  fieldLabel: { color: colors.text, fontWeight: "800" },
  inputRow: {
    flexDirection: "row",
    alignItems: "center",
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 12,
    backgroundColor: "#FAFAFA",
  },
  pickerWrap: {
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 12,
    backgroundColor: "#FAFAFA",
    overflow: "hidden",
  },
  inputIcon: {
    width: 42,
    height: 42,
    alignItems: "center",
    justifyContent: "center",
    borderRightWidth: 1,
    borderRightColor: colors.border,
  },
  fieldInput: {
    flex: 1,
    paddingHorizontal: 12,
    paddingVertical: 10,
    color: colors.text,
  },
  fieldInputMultiline: { minHeight: 96, textAlignVertical: "top" },

  forgotWrap: { alignSelf: "flex-end", paddingVertical: 2 },
  forgotText: { color: colors.primary, fontWeight: "900" },

  dividerRow: { flexDirection: "row", alignItems: "center", gap: 10, marginTop: 4 },
  dividerLine: { flex: 1, height: 1, backgroundColor: colors.border },
  dividerText: { color: colors.textMuted, fontWeight: "900", fontSize: 12 },

  socialRow: { flexDirection: "row", gap: 10 },
  socialBtn: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 10,
    paddingVertical: 12,
    borderRadius: 14,
    borderWidth: 1,
  },
  socialBtnGoogle: { backgroundColor: colors.surface, borderColor: colors.border },
  socialText: { fontWeight: "900", color: colors.text },

  roleRow: { flexDirection: "row", gap: 10 },
  roleBtn: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
    borderRadius: 12,
    paddingVertical: 12,
    borderWidth: 1,
  },
  roleBtnActive: { backgroundColor: colors.headerMiddle, borderColor: colors.headerMiddle },
  roleBtnInactive: { backgroundColor: colors.surface, borderColor: colors.border },
  roleText: { fontWeight: "900" },
  roleTextActive: { color: colors.textOnDark },
  roleTextInactive: { color: colors.text },

  vendorBox: {
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: "#FFFFFF",
    borderRadius: 14,
    padding: 12,
    gap: 12,
  },
  vendorTitle: { fontWeight: "900", color: colors.text },

  policyRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  checkbox: {
    width: 18,
    height: 18,
    borderRadius: 4,
    alignItems: "center",
    justifyContent: "center",
  },
  checkboxEmpty: {
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: "#FAFAFA",
  },
  checkboxChecked: {
    backgroundColor: colors.primary,
  },
  policyText: {
    flex: 1,
    fontSize: 13,
    color: colors.textMuted,
    fontWeight: "700",
  },
  policyLink: {
    color: colors.primary,
    fontWeight: "900",
  },

  primaryBtn: {
    backgroundColor: colors.primary,
    paddingVertical: 12,
    borderRadius: 14,
    alignItems: "center",
    marginTop: 2,
  },
  primaryBtnDisabled: { opacity: 0.55 },
  primaryBtnText: { color: colors.textOnDark, fontWeight: "900" },

  switchText: { textAlign: "center", color: colors.textMuted, fontWeight: "700", marginTop: 6 },
  switchTextStrong: { color: colors.primary, fontWeight: "900" },

  footerSpace: { height: 18 },
});
