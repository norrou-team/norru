import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import * as ImagePicker from "expo-image-picker";
import {
  ActivityIndicator,
  Animated,
  Easing,
  Alert,
  Image,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  useWindowDimensions,
  View,
} from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { useTheme } from "../context/ThemeContext";
import { useCurrency, type DisplayCurrency } from "../context/CurrencyContext";
import { useAuth } from "../auth/AuthContext";
import { apiPostMultipart } from "../api/http";
import { endpoints } from "../api/endpoints";
import { resolvePublicMediaUrl } from "../config/api";
import { askAssistant, type AssistantHistoryTurn, type AssistantProduct, type AssistantResult } from "../api/aiAssistant";
import { apiGetJson } from "../api/http";
import { useDeliveryEtas } from "../modules/delivery/deliveryEta";
import { useKeyboardOffset } from "../modules/live/hooks/useKeyboardOffset";
import { nouruUi, tileColor, type NouruUi } from "../theme/nouruUi";
import type { Product } from "../types/Product";

type Props = {
  onClose?: () => void;
  onOpenProduct?: (p: Product) => void;
  initialQuery?: string;
};

/** Produit tel qu'il s'affiche dans une carte du chat (venant de l'assistant ou de la recherche par photo). */
type CardProduct = {
  key: string;
  title: string;
  price: number | null;
  currency: DisplayCurrency;
  image?: string;
  boutiqueName?: string;
  boutiqueId?: number;
  rating: number;
  product: Product;
};

type ChatItem =
  | { kind: "user"; id: string; text: string }
  | { kind: "assistant"; id: string; result: AssistantResult }
  | { kind: "visual"; id: string; products: CardProduct[]; message: string }
  | { kind: "compare"; id: string; products: CardProduct[] }
  | { kind: "loading"; id: string; label: string };

let seq = 0;
const nextId = () => `m_${Date.now()}_${seq++}`;
/** Clé d'une conversation : le serveur s'en sert pour garder le fil (critères, produits déjà montrés). */
const newConversationKey = () => `c${Date.now().toString(36)}${Math.random().toString(36).slice(2, 10)}`;

function toCurrency(code?: string | null): DisplayCurrency {
  const upper = String(code || "CDF").toUpperCase();
  return upper === "USD" || upper === "EUR" ? upper : "CDF";
}

function fromAssistant(p: AssistantProduct): CardProduct {
  const currency = toCurrency(p.currency);
  const product: Product = {
    id: String(p.product_id),
    product_id: p.product_id,
    title: p.name,
    price: p.price != null ? String(p.price) : "",
    priceValue: p.price ?? undefined,
    currency,
    rating: p.rating || 0,
    ratingCount: p.reviews || 0,
    category: p.category || undefined,
    sku: p.sku || undefined,
    boutiqueName: p.boutique || undefined,
    description: p.short_desc || undefined,
    images: p.image_url ? [p.image_url] : undefined,
  };
  return { key: String(p.product_id), title: p.name, price: p.price, currency, image: p.image_url, boutiqueName: p.boutique || undefined, rating: p.rating || 0, product };
}

function fromProduct(p: Product): CardProduct {
  const raw = p.priceValue ?? Number(String(p.price).replace(/[^\d.,]/g, "").replace(",", "."));
  return {
    key: String(p.id),
    title: p.title || p.name || "Produit",
    price: Number.isFinite(raw) && raw > 0 ? raw : null,
    currency: toCurrency(p.currency),
    image: p.images?.[0] || p.image,
    boutiqueName: p.boutiqueName,
    boutiqueId: p.boutiqueId,
    rating: p.rating || 0,
    product: p,
  };
}

/** Sélection montrée dans le chat : meilleur choix, option économique, option premium, puis le reste de la liste. */
function pickProducts(result: AssistantResult): CardProduct[] {
  const ordered: AssistantProduct[] = [];
  const seen = new Set<number>();
  for (const p of [result.best, result.budget, result.premium, ...(result.shortlist ?? []), ...(result.products ?? [])]) {
    if (p && !seen.has(p.product_id)) { seen.add(p.product_id); ordered.push(p); }
  }
  return ordered.slice(0, 8).map(fromAssistant);
}

/** Repli tant que l'accueil personnalisé n'est pas arrivé (remplacé par les suggestions propres au client). */
const STARTERS = ["Une idée cadeau", "Montre-moi les tendances", "Comment se passe la livraison ?"];
type Intro = { greeting: string; insight: string; prompts: string[]; personalized: boolean };

export default function AssistantScreen({ onClose, onOpenProduct, initialQuery }: Props) {
  const { mode } = useTheme();
  const ui = useMemo(() => nouruUi(mode === "dark"), [mode]);
  const styles = useMemo(() => makeStyles(ui), [ui]);
  const insets = useSafeAreaInsets();
  const { sessionId } = useAuth();
  const { formatPriceFromRaw, displayCurrency } = useCurrency();

  const [items, setItems] = useState<ChatItem[]>([]);
  const [input, setInput] = useState("");
  const [busy, setBusy] = useState(false);
  // Dernière réponse en cours d'écriture (effet « elle tape ») ; les cartes produits apparaissent ensuite.
  const [typingId, setTypingId] = useState<string | null>(null);
  const conversationKey = useRef(newConversationKey());
  const [intro, setIntro] = useState<Intro | null>(null);
  useEffect(() => {
    let alive = true;
    void apiGetJson<Intro & { status: string }>("/nouru_/app/api_php/api_ai_assistant.php?mode=intro", { sessionId, timeoutMs: 6000 }).then((res) => {
      if (alive && res.ok && res.data?.greeting) setIntro(res.data);
    });
    return () => { alive = false; };
  }, [sessionId]);
  const scrollRef = useRef<ScrollView>(null);
  const rootRef = useRef<View | null>(null);
  const { offset: kbOffset } = useKeyboardOffset(rootRef);

  // Tous les produits affichés : leurs délais de livraison arrivent en une seule requête.
  const allCards = useMemo(() => {
    const out: CardProduct[] = [];
    for (const it of items) {
      if (it.kind === "assistant") out.push(...pickProducts(it.result));
      else if (it.kind === "visual" || it.kind === "compare") out.push(...it.products);
    }
    return out;
  }, [items]);
  const etaOf = useDeliveryEtas(allCards.map((c) => ({ boutiqueId: c.boutiqueId, boutiqueName: c.boutiqueName })));

  const scrollToEnd = useCallback(() => {
    setTimeout(() => scrollRef.current?.scrollToEnd({ animated: true }), 60);
  }, []);

  const send = useCallback(
    async (raw: string) => {
      const query = (raw || "").trim();
      if (!query || busy) return;
      setInput("");
      setBusy(true);
      const loadingId = nextId();
      const history: AssistantHistoryTurn[] = [];
      for (const it of items) {
        if (it.kind === "user") history.push({ role: "user", text: it.text });
        else if (it.kind === "assistant") history.push({ role: "assistant", text: it.result.answer || "", agent: it.result.agent });
      }
      setItems((prev) => [...prev, { kind: "user", id: nextId(), text: query }, { kind: "loading", id: loadingId, label: "" }]);
      scrollToEnd();
      const result = await askAssistant({ query, history: history.slice(-12), conversationKey: conversationKey.current, sessionId, displayCurrency });
      const answerId = nextId();
      setTypingId(answerId);
      setItems((prev) => prev.filter((it) => it.id !== loadingId).concat({ kind: "assistant", id: answerId, result }));
      setBusy(false);
      scrollToEnd();
    },
    [busy, items, scrollToEnd, sessionId, displayCurrency]
  );

  // Question venue de l'accueil : elle part toute seule, une seule fois.
  const startedRef = useRef(false);
  useEffect(() => {
    if (startedRef.current || !initialQuery?.trim()) return;
    startedRef.current = true;
    void send(initialQuery);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const searchByPhoto = useCallback(async (source: "camera" | "library") => {
    if (busy) return;
    const permission = source === "camera" ? await ImagePicker.requestCameraPermissionsAsync() : await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      Alert.alert("Autorisation requise", source === "camera" ? "Autorisez la caméra pour photographier un produit." : "Autorisez l'accès à vos photos.");
      return;
    }
    const launch = source === "camera" ? ImagePicker.launchCameraAsync : ImagePicker.launchImageLibraryAsync;
    const picked = await launch({ mediaTypes: ["images"], allowsEditing: true, quality: 0.5, exif: false });
    if (picked.canceled || !picked.assets[0]) return;
    const asset = picked.assets[0];
    const loadingId = nextId();
    setBusy(true);
    setItems((prev) => [...prev, { kind: "user", id: nextId(), text: "Je cherche un produit comme sur cette photo." }, { kind: "loading", id: loadingId, label: "J'analyse votre photo…" }]);
    scrollToEnd();
    let message = "Je n'ai pas pu analyser cette photo pour le moment. Réessayez dans un instant.";
    let products: CardProduct[] = [];
    try {
      const form = new FormData();
      const fileName = asset.fileName || `nouru-scan-${Date.now()}.jpg`;
      if (Platform.OS === "web") {
        const blob = await fetch(asset.uri).then((r) => r.blob());
        form.append("image", blob, fileName);
      } else {
        form.append("image", { uri: asset.uri, name: fileName, type: asset.mimeType || "image/jpeg" } as any);
      }
      // Moteur photo en cours de démarrage (relancé automatiquement par le serveur) : on patiente puis on réessaie.
      let res = await apiPostMultipart<{ success: boolean; products?: Product[]; error?: string }>(endpoints.products.visualSearch.path, form, { sessionId, timeoutMs: 70000 });
      for (let attempt = 0; attempt < 3 && !res.ok && res.status === 503; attempt += 1) {
        await new Promise((resolve) => setTimeout(resolve, 6000));
        res = await apiPostMultipart<{ success: boolean; products?: Product[]; error?: string }>(endpoints.products.visualSearch.path, form, { sessionId, timeoutMs: 70000 });
      }
      if (res.ok && res.data.success) {
        products = (res.data.products ?? []).slice(0, 8).map(fromProduct);
        message = products.length > 0 ? `Voici ${products.length} produit${products.length > 1 ? "s" : ""} proche${products.length > 1 ? "s" : ""} de votre photo :` : "Je n'ai trouvé aucun produit proche de cette photo. Essayez avec une photo plus nette ou décrivez-moi ce que vous cherchez.";
      } else {
        message = "La recherche par photo est momentanément indisponible. Décrivez-moi le produit avec des mots, je le trouve.";
      }
    } catch {
      // message par défaut
    }
    setItems((prev) => prev.filter((it) => it.id !== loadingId).concat({ kind: "visual", id: nextId(), products, message }));
    setBusy(false);
    scrollToEnd();
  }, [busy, scrollToEnd, sessionId]);

  const photoMenu = () => {
    Alert.alert("Rechercher avec une photo", undefined, [
      { text: "Prendre une photo", onPress: () => void searchByPhoto("camera") },
      { text: "Choisir dans la galerie", onPress: () => void searchByPhoto("library") },
      { text: "Annuler", style: "cancel" },
    ]);
  };

  const compare = useCallback((products: CardProduct[]) => {
    setItems((prev) => [...prev, { kind: "compare", id: nextId(), products: products.slice(0, 4) }]);
    scrollToEnd();
  }, [scrollToEnd]);

  const newConversation = () => {
    if (busy) return;
    setItems([]);
    setInput("");
    setTypingId(null);
    conversationKey.current = newConversationKey(); // le serveur repart d'un fil vierge
  };

  const empty = items.length === 0;
  const canSend = !busy && input.trim().length > 0;

  return (
    <View ref={rootRef} collapsable={false} style={[styles.root, { paddingTop: insets.top }]}>
      <View style={styles.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onClose} style={styles.roundBtn}>
          <Ionicons name="chevron-back" size={22} color={ui.ink} />
        </Pressable>
        <View style={styles.logo}>
          <Ionicons name="sparkles" size={16} color={ui.onInk} />
        </View>
        <View style={{ flex: 1, minWidth: 0 }}>
          <Text style={styles.title}>Nourú IA</Text>
          <Text style={styles.subtitle} numberOfLines={1}>Votre assistant d'achat</Text>
        </View>
        <Pressable accessibilityRole="button" accessibilityLabel="Nouvelle conversation" onPress={newConversation} style={styles.roundBtn}>
          <Ionicons name="add" size={24} color={ui.ink} />
        </Pressable>
      </View>

      <ScrollView ref={scrollRef} style={{ flex: 1 }} contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
        {empty ? (
          <View style={styles.intro}>
            <Text style={styles.introTitle}>{intro?.greeting ? `${intro.greeting}` : "Bonjour"}</Text>
            <Text style={styles.introText}>{intro?.insight || "Dites-moi ce que vous cherchez : un produit, une occasion, un budget ou une photo."}</Text>
            <View style={styles.chipsWrap}>
              {(intro?.prompts?.length ? intro.prompts : STARTERS).map((s) => (
                <Pressable key={s} accessibilityRole="button" onPress={() => void send(s)} style={styles.chip}>
                  <Text style={styles.chipText}>{s}</Text>
                </Pressable>
              ))}
            </View>
          </View>
        ) : null}

        {items.map((it) => {
          if (it.kind === "user") {
            return (
              <View key={it.id} style={styles.userRow}>
                <View style={styles.userBubble}><Text style={styles.userText}>{it.text}</Text></View>
              </View>
            );
          }
          if (it.kind === "loading") {
            return (
              <View key={it.id} style={styles.loadingRow} accessibilityLabel="Nourú IA écrit">
                {it.label ? <ActivityIndicator size="small" color={ui.accent} /> : <TypingDots ui={ui} />}
                {it.label ? <Text style={styles.loadingText}>{it.label}</Text> : null}
              </View>
            );
          }
          if (it.kind === "visual") {
            return (
              <View key={it.id} style={styles.block}>
                <Text style={styles.answer}>{it.message}</Text>
                {it.products.length > 0 ? (
                  <>
                    <Carousel cards={it.products} ui={ui} etaOf={etaOf} format={formatPriceFromRaw} onOpen={(c) => onOpenProduct?.(c.product)} />
                    <View style={styles.chipsWrap}>
                      {it.products.length > 1 ? <Chip ui={ui} label={`Comparer les ${Math.min(4, it.products.length)}`} onPress={() => compare(it.products)} /> : null}
                      <Chip ui={ui} label="Moins cher" onPress={() => void send("Je veux des options moins chères")} />
                    </View>
                  </>
                ) : null}
              </View>
            );
          }
          if (it.kind === "compare") {
            return <CompareCard key={it.id} cards={it.products} ui={ui} etaOf={etaOf} format={formatPriceFromRaw} onOpen={(c) => onOpenProduct?.(c.product)} />;
          }
          const cards = pickProducts(it.result);
          // « Moins cher » et « Comparer » sont déjà proposés par l'écran (comparaison en carte) : pas de doublon.
          const suggestions = (it.result.suggestions ?? [])
            .filter((s) => !(cards.length > 0 && /^(moins cher|compar)/i.test(s.trim())))
            .slice(0, 4);
          const writing = it.id === typingId;
          if (writing) {
            return (
              <View key={it.id} style={styles.block}>
                <Typewriter text={it.result.answer || ""} ui={ui} onProgress={scrollToEnd} onDone={() => { setTypingId(null); scrollToEnd(); }} />
              </View>
            );
          }
          return (
            <View key={it.id} style={styles.block}>
              {it.result.answer ? <RichText text={it.result.answer} ui={ui} /> : null}
              {cards.length > 0 ? (
                <Carousel cards={cards} ui={ui} etaOf={etaOf} format={formatPriceFromRaw} onOpen={(c) => onOpenProduct?.(c.product)} />
              ) : null}
              {cards.length > 0 && it.result.expert_tip ? <Text style={styles.note}>{it.result.expert_tip}</Text> : null}
              {it.result.relaxed_budget ? <Text style={styles.note}>Aucun produit dans le budget exact : voici les options les plus proches.</Text> : null}
              {cards.length > 0 || suggestions.length > 0 ? (
                <View style={styles.chipsWrap}>
                  {suggestions.map((s) => <Chip key={s} ui={ui} label={s} onPress={() => void send(s)} />)}
                  {cards.length > 0 ? <Chip ui={ui} label="Moins cher" onPress={() => void send("Je veux des options moins chères")} /> : null}
                  {cards.length > 1 ? <Chip ui={ui} label={`Comparer les ${Math.min(4, cards.length)}`} onPress={() => compare(cards)} /> : null}
                </View>
              ) : null}
            </View>
          );
        })}
      </ScrollView>

      <View style={[styles.composerWrap, { paddingBottom: Math.max(insets.bottom, 10) + kbOffset }]}>
        <View style={styles.composer}>
          <Pressable accessibilityRole="button" accessibilityLabel="Rechercher avec une photo" onPress={photoMenu} disabled={busy} style={[styles.roundBtn, styles.camBtn, busy && { opacity: 0.5 }]}>
            <Ionicons name="camera-outline" size={20} color={ui.ink} />
          </Pressable>
          <View style={styles.inputWrap}>
            <TextInput
              value={input}
              onChangeText={setInput}
              placeholder="Écrivez à Nourú IA…"
              placeholderTextColor={ui.faint}
              style={styles.input}
              multiline
              submitBehavior="submit"
              returnKeyType="send"
              onSubmitEditing={() => void send(input)}
              // Web : Entrée envoie, Maj+Entrée va à la ligne (submitBehavior n'agit que sur mobile).
              onKeyPress={Platform.OS === "web" ? (e) => {
                const ne = e.nativeEvent as unknown as { key: string; shiftKey?: boolean };
                if (ne.key === "Enter" && !ne.shiftKey) {
                  (e as unknown as { preventDefault?: () => void }).preventDefault?.();
                  void send(input);
                }
              } : undefined}
              maxLength={1000}
            />
          </View>
          <Pressable accessibilityRole="button" accessibilityLabel="Envoyer" onPress={() => void send(input)} disabled={!canSend} style={[styles.sendBtn, !canSend && { opacity: 0.45 }]}>
            <Ionicons name="arrow-up" size={20} color="#FFFFFF" />
          </Pressable>
        </View>
      </View>
    </View>
  );
}

/** Trois points qui rebondissent pendant que Nourú IA prépare sa réponse. */
function TypingDots({ ui }: { ui: NouruUi }) {
  const dots = useRef([new Animated.Value(0), new Animated.Value(0), new Animated.Value(0)]).current;
  useEffect(() => {
    const loops = dots.map((v, i) =>
      Animated.loop(
        Animated.sequence([
          Animated.delay(i * 160),
          Animated.timing(v, { toValue: 1, duration: 320, easing: Easing.out(Easing.quad), useNativeDriver: true }),
          Animated.timing(v, { toValue: 0, duration: 320, easing: Easing.in(Easing.quad), useNativeDriver: true }),
          Animated.delay((2 - i) * 160 + 200),
        ])
      )
    );
    loops.forEach((l) => l.start());
    return () => loops.forEach((l) => l.stop());
  }, [dots]);
  return (
    <View style={{ flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 16, paddingVertical: 14, borderRadius: 20, borderTopLeftRadius: 6, backgroundColor: ui.soft }}>
      {dots.map((v, i) => (
        <Animated.View
          key={i}
          style={{
            width: 8,
            height: 8,
            borderRadius: 4,
            backgroundColor: ui.muted,
            opacity: v.interpolate({ inputRange: [0, 1], outputRange: [0.35, 1] }),
            transform: [{ translateY: v.interpolate({ inputRange: [0, 1], outputRange: [0, -5] }) }],
          }}
        />
      ))}
    </View>
  );
}

/** La réponse s'écrit progressivement, comme tapée (≈ 90 caractères par seconde au début, plus vite ensuite). */
function Typewriter({ text, ui, onDone, onProgress }: { text: string; ui: NouruUi; onDone: () => void; onProgress?: () => void }) {
  const [shown, setShown] = useState(0);
  const done = useRef(false);
  useEffect(() => {
    if (!text) { onDone(); return; }
    let n = 0;
    let ticks = 0;
    const timer = setInterval(() => {
      ticks += 1;
      // Rythme naturel : on avance par mots, plus vite pour les longues réponses (jamais plus de ~2,5 s au total).
      const step = Math.max(3, Math.ceil(text.length / 70));
      let next = Math.min(text.length, n + step);
      while (next < text.length && !/\s/.test(text[next])) next += 1;
      n = next;
      setShown(n);
      if (ticks % 6 === 0) onProgress?.();
      if (n >= text.length && !done.current) {
        done.current = true;
        clearInterval(timer);
        onDone();
      }
    }, 35);
    return () => clearInterval(timer);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [text]);
  return (
    <Pressable accessibilityRole="text" accessibilityLabel={text} onPress={() => { if (!done.current) { done.current = true; setShown(text.length); onDone(); } }}>
      <RichText text={text.slice(0, shown)} ui={ui} />
    </Pressable>
  );
}

function Chip({ ui, label, onPress }: { ui: NouruUi; label: string; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={{ minHeight: 34, paddingHorizontal: 13, borderRadius: 17, borderWidth: 1, borderColor: ui.border, backgroundColor: ui.card, alignItems: "center", justifyContent: "center" }}>
      <Text style={{ color: ui.ink, fontSize: 13.5, fontWeight: "600" }}>{label}</Text>
    </Pressable>
  );
}

type EtaFn = ReturnType<typeof useDeliveryEtas>;

function Carousel({ cards, ui, etaOf, format, onOpen }: { cards: CardProduct[]; ui: NouruUi; etaOf: EtaFn; format: (raw: number | string, cur?: DisplayCurrency) => string; onOpen: (c: CardProduct) => void }) {
  const { width } = useWindowDimensions();
  const cardW = Math.min(150, Math.round((width - 40) / 2.4));
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} decelerationRate="fast" snapToInterval={cardW + 12} contentContainerStyle={{ gap: 12, paddingRight: 20 }} style={{ marginHorizontal: -20, paddingLeft: 20 }}>
      {cards.map((c) => {
        const image = resolvePublicMediaUrl(c.image);
        const eta = etaOf({ boutiqueId: c.boutiqueId, boutiqueName: c.boutiqueName });
        return (
          <Pressable key={c.key} accessibilityRole="button" onPress={() => onOpen(c)} style={{ width: cardW, borderRadius: 20, borderWidth: 1, borderColor: ui.border, backgroundColor: ui.card, overflow: "hidden" }}>
            <View style={{ width: "100%", aspectRatio: 1, backgroundColor: tileColor(ui, c.key), alignItems: "center", justifyContent: "center" }}>
              {image ? <Image source={{ uri: image }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Ionicons name="image-outline" size={30} color={ui.faint} />}
            </View>
            <View style={{ padding: 12, gap: 3 }}>
              <Text numberOfLines={1} style={{ color: ui.muted, fontSize: 13.5, fontWeight: "500" }}>{c.boutiqueName || "Boutique Nourú"}</Text>
              <Text numberOfLines={2} style={{ color: ui.ink, fontSize: 13.5, fontWeight: "700", lineHeight: 18, minHeight: 36 }}>{c.title}</Text>
              <Text style={{ color: ui.ink, fontSize: 14.5, fontWeight: "800", marginTop: 2 }}>{c.price != null ? format(c.price, c.currency) : "Prix non communiqué"}</Text>
              {eta ? <Text style={{ color: ui.ok, fontSize: 14, fontWeight: "700" }}>{eta.label}</Text> : null}
            </View>
          </Pressable>
        );
      })}
    </ScrollView>
  );
}

/** Comparaison construite uniquement à partir des données réelles des produits affichés. */
function CompareCard({ cards, ui, etaOf, format, onOpen }: { cards: CardProduct[]; ui: NouruUi; etaOf: EtaFn; format: (raw: number | string, cur?: DisplayCurrency) => string; onOpen: (c: CardProduct) => void }) {
  const priced = cards.filter((c) => c.price != null);
  const usdOf = (c: CardProduct) => (c.price ?? 0) / (c.currency === "CDF" ? 2850 : c.currency === "EUR" ? 0.92 : 1);
  const cheapest = priced.length > 1 ? priced.reduce((a, b) => (usdOf(b) < usdOf(a) ? b : a)).key : null;
  const rated = cards.filter((c) => c.rating > 0);
  const best = rated.length > 1 ? rated.reduce((a, b) => (b.rating > a.rating ? b : a)).key : null;
  return (
    <View style={{ borderRadius: 20, borderWidth: 1, borderColor: ui.border, backgroundColor: ui.card, overflow: "hidden" }}>
      {cards.map((c, i) => {
        const image = resolvePublicMediaUrl(c.image);
        const eta = etaOf({ boutiqueId: c.boutiqueId, boutiqueName: c.boutiqueName });
        return (
          <Pressable key={c.key} accessibilityRole="button" onPress={() => onOpen(c)} style={{ flexDirection: "row", gap: 12, padding: 12, alignItems: "center", borderTopWidth: i === 0 ? 0 : 1, borderTopColor: ui.border }}>
            <View style={{ width: 64, height: 64, borderRadius: 14, overflow: "hidden", backgroundColor: tileColor(ui, c.key), alignItems: "center", justifyContent: "center" }}>
              {image ? <Image source={{ uri: image }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Ionicons name="image-outline" size={22} color={ui.faint} />}
            </View>
            <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
              <Text numberOfLines={1} style={{ color: ui.ink, fontSize: 15.5, fontWeight: "800" }}>{c.title}</Text>
              <Text numberOfLines={1} style={{ color: ui.muted, fontSize: 13 }}>{[c.boutiqueName, c.rating > 0 ? `${c.rating.toFixed(1)} ★` : null].filter(Boolean).join(" · ")}</Text>
              <View style={{ flexDirection: "row", flexWrap: "wrap", gap: 6, alignItems: "center" }}>
                <Text style={{ color: ui.ink, fontSize: 15.5, fontWeight: "800" }}>{c.price != null ? format(c.price, c.currency) : "—"}</Text>
                {c.key === cheapest ? <Tag ui={ui} text="Le moins cher" /> : null}
                {c.key === best ? <Tag ui={ui} text="Mieux noté" /> : null}
              </View>
              {eta ? <Text style={{ color: ui.ok, fontSize: 13, fontWeight: "700" }}>{eta.label}</Text> : null}
            </View>
          </Pressable>
        );
      })}
    </View>
  );
}

function Tag({ ui, text }: { ui: NouruUi; text: string }) {
  return (
    <View style={{ paddingHorizontal: 8, height: 22, borderRadius: 11, backgroundColor: ui.soft, justifyContent: "center" }}>
      <Text style={{ color: ui.ink, fontSize: 11.5, fontWeight: "800" }}>{text}</Text>
    </View>
  );
}

/** Texte de réponse : paragraphes, puces et **gras**. */
function RichText({ text, ui }: { text: string; ui: NouruUi }) {
  const base = { color: ui.text, fontSize: 15.5, lineHeight: 23 } as const;
  return (
    <View style={{ gap: 4 }}>
      {text.split("\n").map((line, i) => {
        const t = line.trim();
        if (!t) return <View key={i} style={{ height: 6 }} />;
        const bullet = /^([-•*]|\d+\.)\s+(.*)$/.exec(t);
        const body = bullet ? bullet[2] : t;
        const parts = body.split(/(\*\*[^*]+\*\*)/g).filter((p) => p !== "");
        const node = parts.map((p, k) => (/^\*\*[^*]+\*\*$/.test(p) ? <Text key={k} style={{ fontWeight: "800" }}>{p.slice(2, -2)}</Text> : <Text key={k}>{p}</Text>));
        return bullet ? (
          <View key={i} style={{ flexDirection: "row", gap: 8 }}>
            <Text style={base}>•</Text>
            <Text style={[base, { flex: 1 }]}>{node}</Text>
          </View>
        ) : (
          <Text key={i} style={base}>{node}</Text>
        );
      })}
    </View>
  );
}

function makeStyles(ui: NouruUi) {
  return StyleSheet.create({
    root: { flex: 1, backgroundColor: ui.bg },
    header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 14, paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: ui.border },
    roundBtn: { width: 36, height: 36, borderRadius: 12, borderWidth: 1, borderColor: ui.border, backgroundColor: ui.card, alignItems: "center", justifyContent: "center" },
    logo: { width: 32, height: 32, borderRadius: 10, backgroundColor: ui.ink, alignItems: "center", justifyContent: "center" },
    title: { color: ui.ink, fontSize: 16, fontWeight: "800" },
    subtitle: { color: ui.muted, fontSize: 12 },
    content: { paddingHorizontal: 16, paddingTop: 14, paddingBottom: 20, gap: 16 },
    intro: { gap: 6, paddingTop: 6 },
    introTitle: { color: ui.ink, fontSize: 20, fontWeight: "800", lineHeight: 26 },
    introText: { color: ui.muted, fontSize: 14, lineHeight: 20 },
    block: { gap: 16 },
    answer: { color: ui.text, fontSize: 15.5, lineHeight: 23 },
    note: { color: ui.muted, fontSize: 14.5, lineHeight: 21 },
    chipsWrap: { flexDirection: "row", flexWrap: "wrap", gap: 8, marginTop: 4 },
    chip: { minHeight: 34, paddingHorizontal: 13, borderRadius: 17, borderWidth: 1, borderColor: ui.border, backgroundColor: ui.card, alignItems: "center", justifyContent: "center" },
    chipText: { color: ui.ink, fontSize: 13.5, fontWeight: "600" },
    userRow: { alignItems: "flex-end" },
    userBubble: { maxWidth: "82%", backgroundColor: ui.ink, borderRadius: 18, borderTopRightRadius: 6, paddingHorizontal: 14, paddingVertical: 10 },
    userText: { color: ui.onInk, fontSize: 15.5, lineHeight: 22 },
    loadingRow: { flexDirection: "row", alignItems: "center", gap: 10 },
    loadingText: { color: ui.muted, fontSize: 16 },
    composerWrap: { paddingHorizontal: 12, paddingTop: 8, borderTopWidth: 1, borderTopColor: ui.border, backgroundColor: ui.bg },
    composer: { flexDirection: "row", alignItems: "flex-end", gap: 8 },
    camBtn: { width: 42, height: 42, borderRadius: 21 },
    inputWrap: { flex: 1, minHeight: 42, borderRadius: 21, backgroundColor: ui.soft, paddingHorizontal: 16, justifyContent: "center" },
    input: { color: ui.ink, fontSize: 15, paddingTop: 10, paddingBottom: 10, minHeight: 40, maxHeight: 120, textAlignVertical: "center", ...(Platform.OS === "web" ? ({ outlineStyle: "none", outlineWidth: 0 } as object) : null) },
    sendBtn: { width: 42, height: 42, borderRadius: 21, backgroundColor: ui.accent, alignItems: "center", justifyContent: "center" },
    disclaimer: { color: ui.muted, fontSize: 13, textAlign: "center" },
  });
}
