import React, { useCallback, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { useTheme } from "../context/ThemeContext";
import type { AppColors } from "../theme/colors";
import {
  askAssistant,
  type AssistantAgent,
  type AssistantHistoryTurn,
  type AssistantProduct,
  type AssistantResult,
} from "../api/aiAssistant";
import type { Product } from "../types/Product";

type Props = {
  onClose?: () => void;
  onOpenProduct?: (p: Product) => void;
  initialQuery?: string;
};

type ChatItem =
  | { kind: "user"; id: string; text: string }
  | { kind: "assistant"; id: string; result: AssistantResult }
  | { kind: "loading"; id: string };

const SUGGESTIONS = [
  "Un téléphone pour la photo à moins de 500$",
  "Un laptop pour le gaming",
  "Des écouteurs avec bonne autonomie",
  "Une montre élégante pas chère",
  "Un cadeau tendance pour femme",
];

let _seq = 0;
const nextId = () => `m_${Date.now()}_${_seq++}`;

function toProduct(p: AssistantProduct): Product {
  return {
    id: String(p.product_id),
    title: p.name,
    price: p.price != null ? String(p.price) : "",
    rating: p.rating || 0,
    ratingCount: p.reviews || 0,
    category: p.category || undefined,
    sku: p.sku || undefined,
    boutiqueName: p.boutique || undefined,
    description: p.short_desc || undefined,
    images: p.image_url ? [p.image_url] : undefined,
  };
}

function priceLabel(p: AssistantProduct, currency?: string | null): string {
  if (p.price == null) return "Prix non communiqué";
  const num = Number.isInteger(p.price)
    ? p.price.toLocaleString("fr-FR")
    : p.price.toFixed(2);
  return currency ? `${num} ${currency}` : num;
}

export default function AssistantScreen({ onClose, onOpenProduct, initialQuery }: Props) {
  const { colors, mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(colors, isDark), [colors, isDark]);
  const insets = useSafeAreaInsets();

  const [items, setItems] = useState<ChatItem[]>([]);
  const [input, setInput] = useState(initialQuery ?? "");
  const [busy, setBusy] = useState(false);
  const scrollRef = useRef<ScrollView>(null);

  const scrollToEnd = useCallback(() => {
    requestAnimationFrame(() => scrollRef.current?.scrollToEnd({ animated: true }));
  }, []);

  const send = useCallback(
    async (raw: string) => {
      const query = (raw || "").trim();
      if (!query || busy) return;
      setInput("");
      setBusy(true);

      const loadingId = nextId();
      // Mémoire contextuelle : on construit l'historique à partir des échanges
      // déjà affichés (12 derniers tours max) avant d'ajouter le nouveau message.
      const history: AssistantHistoryTurn[] = [];
      for (const it of items) {
        if (it.kind === "user") {
          history.push({ role: "user", text: it.text });
        } else if (it.kind === "assistant") {
          history.push({
            role: "assistant",
            text: it.result.answer || "",
            agent: it.result.agent,
          });
        }
      }

      setItems((prev) => [
        ...prev,
        { kind: "user", id: nextId(), text: query },
        { kind: "loading", id: loadingId },
      ]);
      scrollToEnd();

      const result = await askAssistant({ query, history: history.slice(-12) });

      setItems((prev) =>
        prev
          .filter((it) => it.id !== loadingId)
          .concat({ kind: "assistant", id: nextId(), result })
      );
      setBusy(false);
      scrollToEnd();
    },
    [busy, scrollToEnd, items]
  );

  const empty = items.length === 0;

  return (
    <View style={[styles.root, { paddingTop: insets.top }]}>
      {/* Header */}
      <LinearGradient
        colors={["#0B1220", "#3B1D60", "#7C3AED"]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.header}
      >
        <View style={styles.headerRow}>
          <View style={styles.headerBadge}>
            <Ionicons name="sparkles" size={18} color="#FFFFFF" />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.headerEyebrow}>NOURU AI</Text>
            <Text style={styles.headerTitle}>Assistant d'achat</Text>
          </View>
          {onClose ? (
            <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={onClose} style={styles.headerClose}>
              <Ionicons name="close" size={20} color="#FFFFFF" />
            </Pressable>
          ) : null}
        </View>
        <Text style={styles.headerSubtitle}>
          Décrivez votre besoin, je compare et je recommande le meilleur choix NOURU.
        </Text>
      </LinearGradient>

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === "ios" ? "padding" : undefined}
        keyboardVerticalOffset={8}
      >
        <ScrollView
          ref={scrollRef}
          style={{ flex: 1 }}
          contentContainerStyle={styles.scrollContent}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          {empty ? (
            <View style={styles.emptyWrap}>
              <View style={styles.emptyIcon}>
                <Ionicons name="bag-handle" size={26} color={colors.primary} />
              </View>
              <Text style={styles.emptyTitle}>Votre conseiller d'achat intelligent</Text>
              <Text style={styles.emptyText}>
                Posez une question comme à un vendeur expert. Exemples :
              </Text>
              <View style={styles.suggestionsWrap}>
                {SUGGESTIONS.map((s) => (
                  <Pressable key={s} onPress={() => send(s)} style={styles.suggestionChip}>
                    <Ionicons name="search" size={13} color={colors.primary} />
                    <Text style={styles.suggestionText}>{s}</Text>
                  </Pressable>
                ))}
              </View>
            </View>
          ) : null}

          {items.map((it) => {
            if (it.kind === "user") {
              return (
                <View key={it.id} style={styles.userRow}>
                  <View style={styles.userBubble}>
                    <Text style={styles.userText}>{it.text}</Text>
                  </View>
                </View>
              );
            }
            if (it.kind === "loading") {
              return (
                <View key={it.id} style={styles.assistantRow}>
                  <AssistantAvatar styles={styles} />
                  <View style={[styles.assistantBubble, styles.loadingBubble]}>
                    <ActivityIndicator size="small" color={colors.primary} />
                    <Text style={styles.loadingText}>Analyse de votre besoin…</Text>
                  </View>
                </View>
              );
            }
            return (
              <AssistantMessage
                key={it.id}
                result={it.result}
                styles={styles}
                colors={colors}
                onOpenProduct={onOpenProduct}
                onSuggestion={send}
              />
            );
          })}
        </ScrollView>

        {/* Composer */}
        <View style={[styles.composer, { paddingBottom: Math.max(insets.bottom, 10) }]}>
          <View style={styles.inputWrap}>
            <TextInput
              value={input}
              onChangeText={setInput}
              placeholder="Ex : un casque pour le sport…"
              placeholderTextColor={colors.textMuted}
              style={styles.input}
              multiline
              onSubmitEditing={() => send(input)}
              editable={!busy}
              returnKeyType="send"
            />
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Envoyer"
              onPress={() => send(input)}
              disabled={busy || !input.trim()}
              style={[styles.sendBtn, (busy || !input.trim()) && styles.sendBtnDisabled]}
            >
              <Ionicons name="arrow-up" size={20} color="#FFFFFF" />
            </Pressable>
          </View>
        </View>
      </KeyboardAvoidingView>
    </View>
  );
}

function AssistantAvatar({ styles }: { styles: ReturnType<typeof makeStyles> }) {
  return (
    <LinearGradient colors={["#7C3AED", "#EC4899"]} style={styles.avatar}>
      <Ionicons name="sparkles" size={14} color="#FFFFFF" />
    </LinearGradient>
  );
}

const AGENT_BADGES: Record<AssistantAgent, { label: string; icon: keyof typeof Ionicons.glyphMap }> = {
  conversation: { label: "Assistant", icon: "chatbubbles-outline" },
  shopping: { label: "Conseiller d'achat", icon: "bag-handle-outline" },
  boutique: { label: "Conseiller boutique", icon: "storefront-outline" },
  business: { label: "Conseiller business", icon: "trending-up-outline" },
  support: { label: "Support client", icon: "help-buoy-outline" },
  livraison: { label: "Livraison", icon: "cube-outline" },
  paiement: { label: "Paiement", icon: "card-outline" },
  formation: { label: "Formation", icon: "school-outline" },
  technique: { label: "Ingénieur", icon: "code-slash-outline" },
  unknown: { label: "Clarification", icon: "help-circle-outline" },
};

function AssistantMessage({
  result,
  styles,
  colors,
  onOpenProduct,
  onSuggestion,
}: {
  result: AssistantResult;
  styles: ReturnType<typeof makeStyles>;
  colors: AppColors;
  onOpenProduct?: (p: Product) => void;
  onSuggestion?: (q: string) => void;
}) {
  const currency = result.intent?.currency ?? null;
  // "products" = sélection structurée du conseiller d'achat.
  const isProducts =
    result.type === "products" || Boolean(result.best) || Boolean(result.shortlist?.length);
  const badge = result.agent ? AGENT_BADGES[result.agent] : null;
  const suggestions = result.suggestions ?? [];

  return (
    <View style={styles.assistantRow}>
      <AssistantAvatar styles={styles} />
      <View style={styles.assistantContent}>
        {/* Badge agent */}
        {badge ? (
          <View style={styles.agentBadge}>
            <Ionicons name={badge.icon} size={12} color={colors.primary} />
            <Text style={styles.agentBadgeText}>{badge.label}</Text>
          </View>
        ) : null}

        {/* Réponse conversationnelle (tous modes hors sélection produit) */}
        {!isProducts && result.answer ? (
          <View style={styles.assistantBubble}>
            <RichText text={result.answer} styles={styles} />
          </View>
        ) : null}

        {/* Analyse */}
        {result.intent ? (
          <View style={styles.analysisCard}>
            <View style={styles.cardLabelRow}>
              <Ionicons name="search" size={13} color={colors.primary} />
              <Text style={styles.cardLabel}>Analyse de votre besoin</Text>
            </View>
            <Text style={styles.analysisText}>{describeIntent(result.intent)}</Text>
            {result.relaxed_budget ? (
              <Text style={styles.relaxNote}>
                Aucun produit dans le budget exact — voici les options les plus proches.
              </Text>
            ) : null}
          </View>
        ) : null}

        {/* Recommandations */}
        {isProducts && result.best ? (
          <RecoCard
            tag="🥇 Meilleur choix"
            accent={["#F59E0B", "#FBBF24"]}
            product={result.best}
            currency={currency}
            styles={styles}
            colors={colors}
            onOpenProduct={onOpenProduct}
            highlight
          />
        ) : null}

        {isProducts && result.budget && result.budget.product_id !== result.best?.product_id ? (
          <RecoCard
            tag="🥈 Alternative économique"
            accent={["#64748B", "#94A3B8"]}
            product={result.budget}
            currency={currency}
            styles={styles}
            colors={colors}
            onOpenProduct={onOpenProduct}
          />
        ) : null}

        {isProducts && result.premium && result.premium.product_id !== result.best?.product_id ? (
          <RecoCard
            tag="🥉 Option premium"
            accent={["#B45309", "#D97706"]}
            product={result.premium}
            currency={currency}
            styles={styles}
            colors={colors}
            onOpenProduct={onOpenProduct}
          />
        ) : null}

        {/* Comparaison */}
        {isProducts && result.shortlist && result.shortlist.length > 1 ? (
          <View style={styles.compareCard}>
            <View style={styles.cardLabelRow}>
              <Ionicons name="git-compare" size={13} color={colors.primary} />
              <Text style={styles.cardLabel}>Comparaison rapide</Text>
            </View>
            {result.shortlist.map((p) => (
              <Pressable
                key={p.product_id}
                style={styles.compareRow}
                onPress={() => onOpenProduct?.(toProduct(p))}
              >
                <Text style={styles.compareName} numberOfLines={1}>
                  {p.name}
                </Text>
                <Text style={styles.comparePrice}>{priceLabel(p, currency)}</Text>
                {p.rating ? (
                  <View style={styles.compareRating}>
                    <Ionicons name="star" size={11} color="#F59E0B" />
                    <Text style={styles.compareRatingText}>{p.rating}</Text>
                  </View>
                ) : null}
              </Pressable>
            ))}
          </View>
        ) : null}

        {/* Conseil d'expert */}
        {isProducts && result.expert_tip ? (
          <View style={styles.tipCard}>
            <Ionicons name="bulb" size={15} color="#F59E0B" />
            <Text style={styles.tipText}>{result.expert_tip}</Text>
          </View>
        ) : null}

        {/* Suggestions de suivi (chips cliquables) */}
        {suggestions.length && onSuggestion ? (
          <View style={styles.followWrap}>
            {suggestions.map((s) => (
              <Pressable key={s} onPress={() => onSuggestion(s)} style={styles.followChip}>
                <Ionicons name="arrow-forward-circle-outline" size={13} color={colors.primary} />
                <Text style={styles.followText} numberOfLines={2}>{s}</Text>
              </Pressable>
            ))}
          </View>
        ) : null}
      </View>
    </View>
  );
}

function RecoCard({
  tag,
  accent,
  product,
  currency,
  styles,
  colors,
  onOpenProduct,
  highlight,
}: {
  tag: string;
  accent: [string, string];
  product: AssistantProduct;
  currency: string | null;
  styles: ReturnType<typeof makeStyles>;
  colors: AppColors;
  onOpenProduct?: (p: Product) => void;
  highlight?: boolean;
}) {
  return (
    <Pressable
      onPress={() => onOpenProduct?.(toProduct(product))}
      style={[styles.recoCard, highlight && styles.recoCardHighlight]}
    >
      <LinearGradient colors={accent} style={styles.recoTag} start={{ x: 0, y: 0 }} end={{ x: 1, y: 0 }}>
        <Text style={styles.recoTagText}>{tag}</Text>
      </LinearGradient>
      <View style={styles.recoBody}>
        <View style={styles.recoThumb}>
          {product.image_url ? (
            <Image source={{ uri: product.image_url }} style={StyleSheet.absoluteFillObject} />
          ) : (
            <Ionicons name="image-outline" size={22} color={colors.textMuted} />
          )}
        </View>
        <View style={{ flex: 1 }}>
          <Text style={styles.recoName} numberOfLines={2}>
            {product.name}
          </Text>
          <Text style={styles.recoPrice}>{priceLabel(product, currency)}</Text>
          <View style={styles.recoMetaRow}>
            {product.rating ? (
              <View style={styles.metaPill}>
                <Ionicons name="star" size={11} color="#F59E0B" />
                <Text style={styles.metaText}>
                  {product.rating} ({product.reviews})
                </Text>
              </View>
            ) : null}
            {product.sold > 0 ? (
              <View style={styles.metaPill}>
                <Ionicons name="cart" size={11} color={colors.textMuted} />
                <Text style={styles.metaText}>{product.sold} vendus</Text>
              </View>
            ) : null}
            {product.boutique ? (
              <View style={styles.metaPill}>
                <Ionicons name="storefront-outline" size={11} color={colors.textMuted} />
                <Text style={styles.metaText} numberOfLines={1}>
                  {product.boutique}
                </Text>
              </View>
            ) : null}
          </View>
        </View>
      </View>
      <View style={styles.recoCta}>
        <Text style={[styles.recoCtaText, { color: colors.primary }]}>Voir le produit</Text>
        <Ionicons name="arrow-forward" size={14} color={colors.primary} />
      </View>
    </Pressable>
  );
}

/** Rendu léger de markdown conversationnel : **gras**, puces, en-têtes emoji. */
function RichText({
  text,
  styles,
}: {
  text: string;
  styles: ReturnType<typeof makeStyles>;
}) {
  const lines = (text || "").split("\n");
  return (
    <View>
      {lines.map((line, i) => {
        const trimmed = line.trim();
        if (trimmed === "") return <View key={i} style={styles.richGap} />;

        const bulletMatch = /^([-•*])\s+(.*)$/.exec(trimmed);
        if (bulletMatch) {
          return (
            <View key={i} style={styles.richBulletRow}>
              <Text style={styles.richBulletDot}>•</Text>
              <Text style={styles.richText}>{renderInline(bulletMatch[2], styles)}</Text>
            </View>
          );
        }

        const numMatch = /^(\d+)\.\s+(.*)$/.exec(trimmed);
        if (numMatch) {
          return (
            <View key={i} style={styles.richBulletRow}>
              <Text style={styles.richNum}>{numMatch[1]}.</Text>
              <Text style={styles.richText}>{renderInline(numMatch[2], styles)}</Text>
            </View>
          );
        }

        return (
          <Text key={i} style={styles.richText}>
            {renderInline(trimmed, styles)}
          </Text>
        );
      })}
    </View>
  );
}

/** Parse les segments **gras** d'une ligne en spans Text. */
function renderInline(line: string, styles: ReturnType<typeof makeStyles>): React.ReactNode[] {
  const parts = line.split(/(\*\*[^*]+\*\*)/g).filter((s) => s !== "");
  return parts.map((part, idx) => {
    if (/^\*\*[^*]+\*\*$/.test(part)) {
      return (
        <Text key={idx} style={styles.richBold}>
          {part.slice(2, -2)}
        </Text>
      );
    }
    return <Text key={idx}>{part}</Text>;
  });
}

function describeIntent(intent: NonNullable<AssistantResult["intent"]>): string {
  const parts: string[] = [];
  if (intent.product_type) parts.push(`type : ${intent.product_type}`);
  if (intent.usage?.length) parts.push(`usage : ${intent.usage.join(", ")}`);
  if (intent.brand) parts.push(`marque : ${intent.brand}`);
  if (intent.budget_max != null) {
    parts.push(`budget max : ${intent.budget_max}${intent.currency ? " " + intent.currency : ""}`);
  }
  if (intent.priorities?.length) {
    parts.push(`priorités : ${Array.from(new Set(intent.priorities)).join(", ")}`);
  }
  if (!parts.length) return `Recherche : « ${intent.raw_query} »`;
  return parts.join(" · ");
}

function makeStyles(c: AppColors, isDark: boolean) {
  return StyleSheet.create({
    root: { flex: 1, backgroundColor: c.bg },
    header: {
      paddingHorizontal: 18,
      paddingTop: 14,
      paddingBottom: 16,
      borderBottomLeftRadius: 22,
      borderBottomRightRadius: 22,
    },
    headerRow: { flexDirection: "row", alignItems: "center", gap: 12 },
    headerBadge: {
      width: 38,
      height: 38,
      borderRadius: 12,
      backgroundColor: "rgba(255,255,255,0.18)",
      alignItems: "center",
      justifyContent: "center",
    },
    headerEyebrow: { color: "rgba(255,255,255,0.7)", fontSize: 11, fontWeight: "700", letterSpacing: 1.4 },
    headerTitle: { color: "#FFFFFF", fontSize: 19, fontWeight: "800" },
    headerClose: {
      width: 34,
      height: 34,
      borderRadius: 17,
      backgroundColor: "rgba(255,255,255,0.16)",
      alignItems: "center",
      justifyContent: "center",
    },
    headerSubtitle: { color: "rgba(255,255,255,0.86)", fontSize: 12.5, marginTop: 10, lineHeight: 18 },

    scrollContent: { padding: 14, paddingBottom: 24, gap: 12 },

    emptyWrap: { alignItems: "center", paddingTop: 26, paddingHorizontal: 8 },
    emptyIcon: {
      width: 58,
      height: 58,
      borderRadius: 18,
      backgroundColor: isDark ? "rgba(244,68,44,0.12)" : "#FFF0EE",
      alignItems: "center",
      justifyContent: "center",
      marginBottom: 14,
    },
    emptyTitle: { color: c.text, fontSize: 17, fontWeight: "800", textAlign: "center" },
    emptyText: { color: c.textMuted, fontSize: 13, textAlign: "center", marginTop: 6, marginBottom: 16 },
    suggestionsWrap: { gap: 9, alignSelf: "stretch" },
    suggestionChip: {
      flexDirection: "row",
      alignItems: "center",
      gap: 9,
      backgroundColor: c.surface,
      borderWidth: 1,
      borderColor: c.border,
      borderRadius: 14,
      paddingVertical: 12,
      paddingHorizontal: 14,
    },
    suggestionText: { color: c.text, fontSize: 13.5, flex: 1, fontWeight: "500" },

    userRow: { alignItems: "flex-end" },
    userBubble: {
      backgroundColor: c.primary,
      borderRadius: 18,
      borderTopRightRadius: 5,
      paddingVertical: 10,
      paddingHorizontal: 14,
      maxWidth: "86%",
    },
    userText: { color: "#FFFFFF", fontSize: 14, lineHeight: 19 },

    assistantRow: { flexDirection: "row", gap: 9, alignItems: "flex-start" },
    avatar: {
      width: 30,
      height: 30,
      borderRadius: 15,
      alignItems: "center",
      justifyContent: "center",
      marginTop: 2,
    },
    assistantContent: { flex: 1, gap: 10 },
    assistantBubble: {
      backgroundColor: c.surface,
      borderWidth: 1,
      borderColor: c.border,
      borderRadius: 16,
      borderTopLeftRadius: 5,
      padding: 13,
      maxWidth: "94%",
    },
    assistantText: { color: c.text, fontSize: 13.5, lineHeight: 20 },

    // Badge agent (mode courant)
    agentBadge: {
      flexDirection: "row",
      alignItems: "center",
      gap: 5,
      alignSelf: "flex-start",
      backgroundColor: isDark ? "rgba(244,68,44,0.12)" : "#FFF0EE",
      borderRadius: 999,
      paddingVertical: 4,
      paddingHorizontal: 10,
    },
    agentBadgeText: { color: c.primary, fontSize: 11, fontWeight: "800", letterSpacing: 0.3 },

    // Rendu markdown léger
    richGap: { height: 8 },
    richText: { color: c.text, fontSize: 13.5, lineHeight: 21 },
    richBold: { fontWeight: "800", color: c.text },
    richBulletRow: { flexDirection: "row", gap: 7, paddingLeft: 2, marginTop: 2 },
    richBulletDot: { color: c.primary, fontSize: 14, lineHeight: 21 },
    richNum: { color: c.primary, fontSize: 13, fontWeight: "800", lineHeight: 21 },

    // Suggestions de suivi
    followWrap: { flexDirection: "row", flexWrap: "wrap", gap: 8, marginTop: 2 },
    followChip: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      maxWidth: "100%",
      backgroundColor: c.surface,
      borderWidth: 1,
      borderColor: c.border,
      borderRadius: 999,
      paddingVertical: 8,
      paddingHorizontal: 12,
    },
    followText: { color: c.text, fontSize: 12.5, fontWeight: "600", flexShrink: 1 },

    loadingBubble: { flexDirection: "row", alignItems: "center", gap: 10, alignSelf: "flex-start" },
    loadingText: { color: c.textMuted, fontSize: 13 },

    cardLabelRow: { flexDirection: "row", alignItems: "center", gap: 6, marginBottom: 7 },
    cardLabel: { color: c.textMuted, fontSize: 11.5, fontWeight: "700", letterSpacing: 0.4, textTransform: "uppercase" },

    analysisCard: {
      backgroundColor: isDark ? "rgba(124,58,237,0.10)" : "#F7F3FF",
      borderWidth: 1,
      borderColor: isDark ? "rgba(124,58,237,0.30)" : "#E6DAFB",
      borderRadius: 14,
      padding: 12,
    },
    analysisText: { color: c.text, fontSize: 13, lineHeight: 19 },
    relaxNote: { color: c.textMuted, fontSize: 11.5, marginTop: 7, fontStyle: "italic" },

    recoCard: {
      backgroundColor: c.surface,
      borderWidth: 1,
      borderColor: c.border,
      borderRadius: 16,
      overflow: "hidden",
    },
    recoCardHighlight: { borderColor: "#F59E0B", borderWidth: 1.5 },
    recoTag: { alignSelf: "flex-start", paddingHorizontal: 11, paddingVertical: 5, borderBottomRightRadius: 12 },
    recoTagText: { color: "#1A1206", fontSize: 11.5, fontWeight: "800" },
    recoBody: { flexDirection: "row", gap: 12, padding: 12 },
    recoThumb: {
      width: 66,
      height: 66,
      borderRadius: 12,
      backgroundColor: isDark ? "#0C1622" : "#F1F3F6",
      alignItems: "center",
      justifyContent: "center",
      overflow: "hidden",
    },
    recoName: { color: c.text, fontSize: 14, fontWeight: "700", lineHeight: 19 },
    recoPrice: { color: c.primary, fontSize: 15, fontWeight: "800", marginTop: 3 },
    recoMetaRow: { flexDirection: "row", flexWrap: "wrap", gap: 6, marginTop: 7 },
    metaPill: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      backgroundColor: isDark ? "rgba(255,255,255,0.06)" : "#F2F4F7",
      borderRadius: 8,
      paddingHorizontal: 7,
      paddingVertical: 3,
      maxWidth: 150,
    },
    metaText: { color: c.textMuted, fontSize: 11, fontWeight: "600" },
    recoCta: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "flex-end",
      gap: 5,
      paddingHorizontal: 12,
      paddingBottom: 11,
    },
    recoCtaText: { fontSize: 12.5, fontWeight: "700" },

    compareCard: {
      backgroundColor: c.surface,
      borderWidth: 1,
      borderColor: c.border,
      borderRadius: 14,
      padding: 12,
    },
    compareRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      paddingVertical: 8,
      borderTopWidth: 1,
      borderTopColor: c.border,
    },
    compareName: { color: c.text, fontSize: 13, flex: 1, fontWeight: "600" },
    comparePrice: { color: c.primary, fontSize: 13, fontWeight: "700" },
    compareRating: { flexDirection: "row", alignItems: "center", gap: 3 },
    compareRatingText: { color: c.textMuted, fontSize: 12, fontWeight: "600" },

    tipCard: {
      flexDirection: "row",
      gap: 9,
      alignItems: "flex-start",
      backgroundColor: isDark ? "rgba(245,158,11,0.10)" : "#FFFBEB",
      borderWidth: 1,
      borderColor: isDark ? "rgba(245,158,11,0.28)" : "#FDE9B8",
      borderRadius: 14,
      padding: 12,
    },
    tipText: { color: c.text, fontSize: 12.5, lineHeight: 18, flex: 1 },

    composer: {
      borderTopWidth: 1,
      borderTopColor: c.border,
      backgroundColor: c.bg,
      paddingHorizontal: 12,
      paddingTop: 10,
    },
    inputWrap: {
      flexDirection: "row",
      alignItems: "flex-end",
      gap: 9,
      backgroundColor: c.surface,
      borderWidth: 1,
      borderColor: c.border,
      borderRadius: 22,
      paddingLeft: 16,
      paddingRight: 6,
      paddingVertical: 6,
    },
    input: {
      flex: 1,
      color: c.text,
      fontSize: 14.5,
      maxHeight: 110,
      paddingVertical: Platform.OS === "ios" ? 8 : 4,
    },
    sendBtn: {
      width: 38,
      height: 38,
      borderRadius: 19,
      backgroundColor: c.primary,
      alignItems: "center",
      justifyContent: "center",
    },
    sendBtnDisabled: { opacity: 0.45 },
  });
}
