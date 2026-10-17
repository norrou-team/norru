import AsyncStorage from "@react-native-async-storage/async-storage";
import { Feather, Ionicons } from "@expo/vector-icons";
import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import {
  ActivityIndicator,
  Animated,
  Easing,
  Image,
  Keyboard,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
  useWindowDimensions,
} from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { apiGetJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { resolvePublicMediaUrl } from "../../config/api";
import { useCurrency, type DisplayCurrency } from "../../context/CurrencyContext";
import { nouruUi, tileColor, type NouruUi } from "../../theme/nouruUi";

/* ───────── Contrat de api_search_suggest.php ───────── */

export type SuggestItem = {
  text: string;
  completion: string;
  category: { id: number; name: string } | null;
  products: number;
  popular: boolean;
  recent: boolean;
};

export type SuggestBoutique = {
  id: string;
  name: string;
  initials: string;
  verified: boolean;
  subtitle: string;
  city: string;
  products: number;
};

export type SuggestProduct = {
  id: string;
  title: string;
  price: string;
  priceValue: number;
  oldPriceValue: number;
  currency: string;
  image: string;
  boutiqueName: string;
  category: string;
  inStock: boolean;
};

type SuggestResponse = {
  success: boolean;
  query: string;
  suggestions: SuggestItem[];
  boutiques: SuggestBoutique[];
  products: SuggestProduct[];
  totalProducts?: number;
  trends: { title: string; items: { text: string; query: string }[] };
  corrected: string | null;
  /** Champ vide : contenu propre au client (vus récemment, ses catégories, sélection pour lui). */
  forYou?: {
    personalized: boolean;
    title: string;
    recentlyViewed: (SuggestProduct & { reason?: string })[];
    categories: { id: number; name: string }[];
    products: (SuggestProduct & { reason?: string })[];
  };
};

/** Minuscules sans accents (comparaisons de préfixes côté app). */
const fold = (t: string) => t.toLocaleLowerCase("fr").normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();

type Props = {
  visible: boolean;
  isDark: boolean;
  sessionId?: string | null;
  city?: string | null;
  onClose: () => void;
  /** Recherche validée (clavier, suggestion, tendance, « Voir les résultats »). */
  onSubmit: (query: string) => void;
  onOpenProduct: (product: SuggestProduct) => void;
  onOpenBoutique: (boutique: SuggestBoutique) => void;
  /** Absents : le bouton correspondant n'est pas affiché. */
  onPhotoSearch?: () => void;
  onAskAi?: (question: string) => void;
  /** Texte déjà saisi (page de résultats : on reprend la recherche en cours). */
  initialQuery?: string;
};

const RECENT_KEY = "nouru.search.recent.v1";
const RECENT_MAX = 8;
const DEBOUNCE_MS = 60;

async function readRecent(): Promise<string[]> {
  try {
    const raw = await AsyncStorage.getItem(RECENT_KEY);
    const list = raw ? JSON.parse(raw) : [];
    return Array.isArray(list) ? list.filter((v) => typeof v === "string").slice(0, RECENT_MAX) : [];
  } catch {
    return [];
  }
}

async function writeRecent(list: string[]) {
  try {
    await AsyncStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, RECENT_MAX)));
  } catch {
    // stockage local indisponible : l'historique n'est simplement pas conservé
  }
}

/**
 * Réponses gardées pour toute la session de l'app (avant : perdues à chaque fermeture de la recherche,
 * chaque ouverture repartait de zéro). Préremplies en arrière-plan par prefetchSearchSuggest().
 */
const SHARED_CACHE = new Map<string, SuggestResponse>();

/** Prépare le contenu d'ouverture de la recherche (appelé à l'affichage de l'accueil) : ouverture instantanée. */
export async function prefetchSearchSuggest(sessionId?: string | null, city?: string) {
  if (SHARED_CACHE.has("")) return;
  const params = new URLSearchParams({ q: "" });
  if (city) params.set("city", city);
  const res = await apiGetJson<SuggestResponse>(`${endpoints.products.searchSuggest.path}?${params.toString()}`, { sessionId, timeoutMs: 8000 });
  if (res.ok && res.data?.success) SHARED_CACHE.set("", res.data);
}

/** Écran de recherche plein écran : suggestions instantanées dès la première lettre. */
export default function SearchSuggestOverlay({ visible, isDark, sessionId, city, onClose, onSubmit, onOpenProduct, onOpenBoutique, onPhotoSearch, onAskAi, initialQuery }: Props) {
  const ui = useMemo(() => nouruUi(isDark), [isDark]);
  const styles = useMemo(() => makeStyles(ui), [ui]);
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const { formatPriceFromRaw } = useCurrency();

  const inputRef = useRef<TextInput>(null);
  const [query, setQuery] = useState("");
  const [data, setData] = useState<SuggestResponse | null>(null);
  const [loading, setLoading] = useState(false);
  const [failed, setFailed] = useState(false);
  const [recent, setRecent] = useState<string[]>([]);
  const cache = useRef(SHARED_CACHE);
  const requestId = useRef(0);
  const appear = useRef(new Animated.Value(0)).current;

  // Ouverture : champ vide, clavier ouvert, historique relu, légère apparition.
  useEffect(() => {
    if (!visible) return;
    setQuery(initialQuery ? `${initialQuery}` : "");
    setFailed(false);
    void readRecent().then(setRecent);
    appear.setValue(1); // ouverture instantanée (l'ancienne apparition en fondu retardait l'écran)
    const t = setTimeout(() => inputRef.current?.focus(), Platform.OS === "android" ? 60 : 0);
    return () => clearTimeout(t);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [appear, visible]);

  const load = useCallback(
    async (q: string) => {
      const key = q.toLocaleLowerCase("fr");
      const id = ++requestId.current;
      const cached = cache.current.get(key);
      if (cached) {
        setData(cached);
        setLoading(false);
        setFailed(false);
        if (key !== "") return; // champ vide : affiché tout de suite, puis rafraîchi (contenu « Pour vous » à jour)
      } else if (key !== "") {
        // Instantané : on part de la plus longue saisie déjà reçue (« rob » pour « robe ») et on filtre localement.
        const typed = fold(q);
        let base: SuggestResponse | null = null;
        let baseLen = 0;
        cache.current.forEach((value, k) => {
          const fk = fold(k);
          if (fk !== "" && typed.startsWith(fk) && fk.length > baseLen) { base = value; baseLen = fk.length; }
        });
        if (base) {
          const b = base as SuggestResponse;
          setData({
            ...b,
            query: q,
            suggestions: b.suggestions.filter((x) => fold(x.text).startsWith(typed)).map((x) => ({ ...x, completion: x.text.slice(q.trim().length) })),
            products: b.products.filter((p) => fold(p.title).includes(typed.split(" ").pop() || typed)),
            boutiques: b.boutiques.filter((x) => fold(x.name).replace(/^@/, "").includes(typed.split(" ")[0])),
          });
        }
      }
      setLoading(true);
      const params = new URLSearchParams({ q });
      if (city) params.set("city", city);
      const res = await apiGetJson<SuggestResponse>(`${endpoints.products.searchSuggest.path}?${params.toString()}`, {
        sessionId,
        timeoutMs: 6000,
      });
      if (id !== requestId.current) return; // une frappe plus récente a déjà répondu
      setLoading(false);
      if (!res.ok || !res.data?.success) {
        setFailed(true);
        return;
      }
      setFailed(false);
      cache.current.set(key, res.data);
      if (cache.current.size > 80) cache.current.delete(cache.current.keys().next().value as string);
      setData(res.data);
    },
    [city, sessionId]
  );

  // Frappe : appel après une courte pause (les réponses en cache sont instantanées).
  useEffect(() => {
    if (!visible) return;
    const q = query.trim().length === 0 ? "" : query;
    const t = setTimeout(() => void load(q), q === "" || cache.current.has(q.toLocaleLowerCase("fr")) ? 0 : DEBOUNCE_MS);
    return () => clearTimeout(t);
  }, [load, query, visible]);

  const submit = useCallback(
    (raw: string) => {
      const q = raw.trim();
      if (q.length < 2) return;
      const next = [q, ...recent.filter((r) => r.toLocaleLowerCase("fr") !== q.toLocaleLowerCase("fr"))].slice(0, RECENT_MAX);
      setRecent(next);
      void writeRecent(next);
      Keyboard.dismiss();
      onSubmit(q);
    },
    [onSubmit, recent]
  );

  const removeRecent = (item: string) => {
    const next = recent.filter((r) => r !== item);
    setRecent(next);
    void writeRecent(next);
  };

  const refine = (text: string) => {
    setQuery(`${text} `);
    inputRef.current?.focus();
  };

  const typed = query.trim();
  const hasQuery = typed.length > 0;
  const showResults = hasQuery && data && data.query.trim().toLocaleLowerCase("fr") === typed.toLocaleLowerCase("fr");
  const cardWidth = Math.floor((Math.min(width, 640) - 32 - 16) / 3);
  const trends = data?.trends?.items ?? [];
  const forYou = data?.forYou ?? cache.current.get("")?.forYou;
  const miniW = 112;
  const renderMiniCard = (p: SuggestProduct, reason?: string) => {
    const img = p.image ? resolvePublicMediaUrl(p.image) : "";
    return (
      <Pressable key={`${reason ? "r" : "v"}-${p.id}`} accessibilityRole="button" accessibilityLabel={p.title} onPress={() => onOpenProduct(p)} style={({ pressed }) => [{ width: miniW }, pressed && { opacity: 0.8 }]}>
        <View style={[styles.productImage, { width: miniW, height: miniW, backgroundColor: tileColor(ui, p.id) }]}>
          {img ? <Image source={{ uri: img }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Ionicons name="image-outline" size={18} color={ui.faint} />}
        </View>
        <Text style={styles.productTitle} numberOfLines={1}>{p.title}</Text>
        <Text style={styles.productPrice} numberOfLines={1}>{formatPriceFromRaw(p.priceValue, (p.currency as DisplayCurrency) || "CDF")}</Text>
        {reason ? <Text style={styles.miniReason} numberOfLines={1}>{reason}</Text> : null}
      </Pressable>
    );
  };

  const renderSuggestion = (s: SuggestItem, index: number) => {
    const head = s.completion && s.text.length >= s.completion.length ? s.text.slice(0, s.text.length - s.completion.length) : s.text;
    const tail = s.completion && s.text.length >= s.completion.length ? s.text.slice(s.text.length - s.completion.length) : "";
    return (
      <Pressable
        key={`${s.text}-${index}`}
        accessibilityRole="button"
        accessibilityLabel={`Rechercher ${s.text}${s.category ? ` dans ${s.category.name}` : ""}`}
        onPress={() => submit(s.text)}
        style={({ pressed }) => [styles.row, pressed && styles.rowPressed]}
      >
        <Ionicons name={s.recent ? "time-outline" : "search-outline"} size={18} color={ui.muted} />
        <View style={styles.rowBody}>
          <Text style={styles.rowText} numberOfLines={1}>
            <Text style={styles.typedPart}>{head}</Text>
            <Text style={styles.completionPart}>{tail}</Text>
          </Text>
          {s.category ? <Text style={styles.rowContext} numberOfLines={1}>dans {s.category.name}</Text> : null}
        </View>
        <Pressable accessibilityRole="button" accessibilityLabel={`Compléter avec ${s.text}`} hitSlop={12} onPress={() => refine(s.text)} style={styles.refineBtn}>
          <Feather name="arrow-up-left" size={17} color={ui.faint} />
        </Pressable>
      </Pressable>
    );
  };

  return (
    <Modal visible={visible} animationType="none" presentationStyle="fullScreen" onRequestClose={onClose} statusBarTranslucent>
      <Animated.View
        style={[
          styles.root,
          { paddingTop: insets.top + 10, opacity: appear, transform: [{ translateY: appear.interpolate({ inputRange: [0, 1], outputRange: [12, 0] }) }] },
        ]}
      >
        {/* Champ de recherche */}
        <View style={styles.searchRow}>
          <View style={styles.searchField}>
            <Ionicons name="search-outline" size={18} color={ui.text} />
            <TextInput
              ref={inputRef}
              autoFocus
              value={query}
              onChangeText={setQuery}
              placeholder="Produits, boutiques, marques"
              placeholderTextColor={ui.faint}
              style={styles.input}
              autoCorrect={false}
              autoCapitalize="none"
              returnKeyType="search"
              onSubmitEditing={() => submit(query)}
              accessibilityLabel="Rechercher sur Nourú"
            />
            {loading && hasQuery ? <ActivityIndicator size="small" color={ui.faint} style={{ marginRight: 6 }} /> : null}
            {query.length > 0 ? (
              <Pressable accessibilityRole="button" accessibilityLabel="Effacer la recherche" hitSlop={10} onPress={() => { setQuery(""); inputRef.current?.focus(); }}>
                <Ionicons name="close-circle" size={18} color={ui.faint} />
              </Pressable>
            ) : null}
          </View>
          <Pressable accessibilityRole="button" accessibilityLabel="Annuler" hitSlop={8} onPress={() => { Keyboard.dismiss(); onClose(); }}>
            <Text style={styles.cancel}>Annuler</Text>
          </Pressable>
        </View>

        <ScrollView keyboardShouldPersistTaps="handled" keyboardDismissMode="on-drag" contentContainerStyle={{ paddingBottom: insets.bottom + 32 }} showsVerticalScrollIndicator={false}>
          {/* Raccourcis */}
          {onPhotoSearch || onAskAi ? (
            <View style={styles.actions}>
              {onPhotoSearch ? (
                <Pressable accessibilityRole="button" onPress={onPhotoSearch} style={({ pressed }) => [styles.actionOutline, pressed && styles.rowPressed]}>
                  <Ionicons name="scan-outline" size={16} color={ui.text} />
                  <Text style={styles.actionOutlineText}>Par photo</Text>
                </Pressable>
              ) : null}
              {onAskAi ? (
                <Pressable accessibilityRole="button" onPress={() => onAskAi(typed)} style={({ pressed }) => [styles.actionInk, pressed && { opacity: 0.85 }]}>
                  <Ionicons name="sparkles-outline" size={15} color={ui.onInk} />
                  <Text style={styles.actionInkText} numberOfLines={1} adjustsFontSizeToFit minimumFontScale={0.85}>Demander à Nourú IA</Text>
                </Pressable>
              ) : null}
            </View>
          ) : null}

          {failed && hasQuery ? (
            <Pressable style={styles.notice} onPress={() => void load(query)} accessibilityRole="button">
              <Ionicons name="cloud-offline-outline" size={18} color={ui.muted} />
              <Text style={styles.noticeText}>Suggestions momentanément indisponibles. Touchez pour réessayer, ou validez votre recherche.</Text>
            </Pressable>
          ) : null}

          {/* Sans saisie : recherches récentes */}
          {!hasQuery && recent.length > 0 ? (
            <View style={styles.section}>
              <View style={styles.sectionHead}>
                <Text style={styles.sectionTitle}>RECHERCHES RÉCENTES</Text>
                <Pressable accessibilityRole="button" hitSlop={8} onPress={() => { setRecent([]); void writeRecent([]); }}>
                  <Text style={styles.link}>Effacer</Text>
                </Pressable>
              </View>
              {recent.map((item) => (
                <Pressable key={item} accessibilityRole="button" onPress={() => submit(item)} style={({ pressed }) => [styles.row, pressed && styles.rowPressed]}>
                  <Ionicons name="time-outline" size={18} color={ui.muted} />
                  <View style={styles.rowBody}>
                    <Text style={styles.rowTextPlain} numberOfLines={1}>{item}</Text>
                  </View>
                  <Pressable accessibilityRole="button" accessibilityLabel={`Retirer ${item}`} hitSlop={12} onPress={() => removeRecent(item)} style={styles.refineBtn}>
                    <Ionicons name="close" size={18} color={ui.faint} />
                  </Pressable>
                </Pressable>
              ))}
            </View>
          ) : null}

          {/* Suggestions */}
          {showResults ? (
            <View>
              {data.corrected ? (
                <Text style={styles.corrected}>
                  Résultats pour <Text style={styles.correctedStrong}>{data.corrected}</Text>
                </Text>
              ) : null}
              {data.suggestions.map(renderSuggestion)}
              {data.suggestions.length === 0 ? (
                <Pressable accessibilityRole="button" onPress={() => submit(typed)} style={({ pressed }) => [styles.row, pressed && styles.rowPressed]}>
                  <Ionicons name="search-outline" size={18} color={ui.muted} />
                  <View style={styles.rowBody}>
                    <Text style={styles.rowTextPlain} numberOfLines={1}>Rechercher « {typed} »</Text>
                  </View>
                </Pressable>
              ) : null}

              {data.boutiques.length > 0 ? (
                <View style={styles.section}>
                  <Text style={styles.sectionTitle}>BOUTIQUES</Text>
                  {data.boutiques.map((b, __k) => (
                    <Pressable
                      key={`${b.id}-${__k}`}
                      accessibilityRole="button"
                      accessibilityLabel={`Boutique ${b.name}`}
                      onPress={() => onOpenBoutique(b)}
                      style={({ pressed }) => [styles.shopCard, pressed && styles.rowPressed]}
                    >
                      <View style={[styles.avatar, { backgroundColor: tileColor(ui, b.id) }]}>
                        <Text style={styles.avatarText}>{b.initials}</Text>
                      </View>
                      <View style={{ flex: 1, minWidth: 0 }}>
                        <View style={styles.shopNameRow}>
                          <Text style={styles.shopName} numberOfLines={1}>{b.name}</Text>
                          {b.verified ? <Ionicons name="checkmark-circle" size={17} color="#2563EB" accessibilityLabel="Boutique vérifiée" /> : null}
                        </View>
                        {b.subtitle ? <Text style={styles.shopSub} numberOfLines={1}>{b.subtitle}</Text> : null}
                      </View>
                      <Ionicons name="chevron-forward" size={17} color={ui.text} />
                    </Pressable>
                  ))}
                </View>
              ) : null}

              {data.products.length > 0 ? (
                <View style={styles.section}>
                  <View style={styles.sectionHead}>
                    <Text style={styles.sectionTitle}>PRODUITS</Text>
                    <Pressable accessibilityRole="button" hitSlop={8} onPress={() => submit(data.corrected || typed)}>
                      <Text style={styles.seeAll}>Voir les résultats</Text>
                    </Pressable>
                  </View>
                  <ScrollView horizontal showsHorizontalScrollIndicator={false} keyboardShouldPersistTaps="handled" contentContainerStyle={{ gap: 8 }}>
                    {data.products.map((p, __k) => {
                      const img = p.image ? resolvePublicMediaUrl(p.image) : "";
                      return (
                        <Pressable
                          key={`${p.id}-${__k}`}
                          accessibilityRole="button"
                          accessibilityLabel={`${p.title}, ${p.price}`}
                          onPress={() => onOpenProduct(p)}
                          style={({ pressed }) => [{ width: cardWidth }, pressed && { opacity: 0.8 }]}
                        >
                          <View style={[styles.productImage, { width: cardWidth, height: Math.round(cardWidth * 1.15), backgroundColor: tileColor(ui, p.id) }]}>
                            {img ? <Image source={{ uri: img }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Ionicons name="image-outline" size={22} color={ui.faint} />}
                            {!p.inStock ? <Text style={styles.soldOut}>Épuisé</Text> : null}
                          </View>
                          <Text style={styles.productTitle} numberOfLines={2}>{p.title}</Text>
                          <Text style={styles.productPrice} numberOfLines={1}>
                            {formatPriceFromRaw(p.priceValue, (p.currency as DisplayCurrency) || "CDF")}
                          </Text>
                        </Pressable>
                      );
                    })}
                  </ScrollView>
                </View>
              ) : null}
            </View>
          ) : null}

          {/* Tendances (toujours utiles : avec ou sans saisie) */}
          {trends.length > 0 && (!hasQuery || showResults) ? (
            <View style={styles.section}>
              <Text style={styles.sectionTitle}>{(data?.trends.title ?? "Tendances").toLocaleUpperCase("fr")}</Text>
              <View style={styles.chips}>
                {trends.map((t, i) => (
                  <Pressable key={t.query} accessibilityRole="button" onPress={() => submit(t.query)} style={({ pressed }) => [styles.chip, pressed && styles.rowPressed]}>
                    <Text style={styles.chipRank}>{i + 1}</Text>
                    <Text style={styles.chipText} numberOfLines={1}>{t.text}</Text>
                  </Pressable>
                ))}
              </View>
            </View>
          ) : null}
          {!hasQuery && forYou ? (
            <>
              {forYou.products.length > 0 ? (
                <View style={styles.section}>
                  <Text style={styles.sectionTitle}>{forYou.title.toLocaleUpperCase("fr")}</Text>
                  <ScrollView horizontal showsHorizontalScrollIndicator={false} keyboardShouldPersistTaps="handled" contentContainerStyle={{ gap: 8 }}>
                    {forYou.products.map((p) => renderMiniCard(p, p.reason))}
                  </ScrollView>
                </View>
              ) : null}
              {forYou.recentlyViewed.length > 0 ? (
                <View style={styles.section}>
                  <Text style={styles.sectionTitle}>VUS RÉCEMMENT</Text>
                  <ScrollView horizontal showsHorizontalScrollIndicator={false} keyboardShouldPersistTaps="handled" contentContainerStyle={{ gap: 8 }}>
                    {forYou.recentlyViewed.map((p) => renderMiniCard(p))}
                  </ScrollView>
                </View>
              ) : null}
              {forYou.categories.length > 0 ? (
                <View style={styles.section}>
                  <Text style={styles.sectionTitle}>{forYou.personalized ? "VOS CATÉGORIES" : "CATÉGORIES DU MOMENT"}</Text>
                  <View style={styles.chips}>
                    {forYou.categories.map((c, __k) => (
                      <Pressable key={`${c.id}-${__k}`} accessibilityRole="button" onPress={() => submit(c.name)} style={({ pressed }) => [styles.chip, pressed && styles.rowPressed]}>
                        <Text style={styles.chipText} numberOfLines={1}>{c.name}</Text>
                      </Pressable>
                    ))}
                  </View>
                </View>
              ) : null}
            </>
          ) : null}
        </ScrollView>
      </Animated.View>
    </Modal>
  );
}

function makeStyles(ui: NouruUi) {
  return StyleSheet.create({
    root: { flex: 1, backgroundColor: ui.bg },
    searchRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 14, paddingBottom: 10, borderBottomWidth: 1, borderBottomColor: ui.border },
    searchField: {
      flex: 1,
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      height: 44,
      borderRadius: 22,
      borderWidth: 1.5,
      borderColor: ui.ink,
      paddingHorizontal: 14,
      backgroundColor: ui.card,
    },
    input: { flex: 1, fontSize: 15.5, color: ui.text, paddingVertical: 0, ...(Platform.OS === "web" ? ({ outlineStyle: "none", outlineWidth: 0 } as object) : null) },
    cancel: { fontSize: 14.5, fontWeight: "700", color: ui.text },

    actions: { flexDirection: "row", gap: 8, paddingHorizontal: 14, paddingTop: 12, paddingBottom: 4 },
    actionOutline: {
      flex: 1,
      height: 38,
      borderRadius: 19,
      borderWidth: 1,
      borderColor: ui.border,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 6,
      backgroundColor: ui.card,
    },
    actionOutlineText: { fontSize: 13.5, fontWeight: "700", color: ui.text },
    actionInk: { flex: 1.45, height: 38, borderRadius: 19, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, backgroundColor: ui.ink, paddingHorizontal: 10 },
    actionInkText: { fontSize: 13.5, fontWeight: "700", color: ui.onInk, flexShrink: 1 },

    row: { flexDirection: "row", alignItems: "center", gap: 12, paddingHorizontal: 18, paddingVertical: 10, minHeight: 46 },
    rowPressed: { backgroundColor: ui.soft },
    rowBody: { flex: 1, minWidth: 0 },
    rowText: { fontSize: 15.5 },
    rowTextPlain: { fontSize: 15.5, color: ui.text },
    typedPart: { color: ui.muted, fontWeight: "400" },
    completionPart: { color: ui.text, fontWeight: "800" },
    rowContext: { fontSize: 12.5, color: ui.accent, marginTop: 1, fontWeight: "500" },
    refineBtn: { padding: 4 },

    corrected: { paddingHorizontal: 18, paddingTop: 10, fontSize: 12.5, color: ui.muted },
    correctedStrong: { color: ui.text, fontWeight: "700" },

    notice: { flexDirection: "row", gap: 8, alignItems: "center", marginHorizontal: 14, marginTop: 10, padding: 10, borderRadius: 12, backgroundColor: ui.soft },
    noticeText: { flex: 1, fontSize: 12.5, color: ui.muted },

    section: { paddingHorizontal: 14, paddingTop: 16 },
    sectionHead: { flexDirection: "row", alignItems: "baseline", justifyContent: "space-between" },
    sectionTitle: { fontSize: 11.5, fontWeight: "800", letterSpacing: 1.4, color: ui.muted, marginBottom: 8 },
    link: { fontSize: 12.5, fontWeight: "700", color: ui.muted, marginBottom: 8 },
    seeAll: { fontSize: 13.5, fontWeight: "700", color: ui.text, textDecorationLine: "underline", marginBottom: 8 },

    shopCard: {
      flexDirection: "row",
      alignItems: "center",
      gap: 12,
      paddingVertical: 10,
      paddingHorizontal: 12,
      borderRadius: 14,
      borderWidth: 1,
      borderColor: ui.border,
      backgroundColor: ui.card,
      marginBottom: 8,
    },
    avatar: { width: 40, height: 40, borderRadius: 10, alignItems: "center", justifyContent: "center" },
    avatarText: { fontSize: 14, fontWeight: "800", color: ui.text },
    shopNameRow: { flexDirection: "row", alignItems: "center", gap: 5 },
    shopName: { fontSize: 15, fontWeight: "700", color: ui.text, flexShrink: 1 },
    shopSub: { fontSize: 12.5, color: ui.muted, marginTop: 1 },

    productImage: { borderRadius: 10, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    soldOut: { position: "absolute", left: 6, bottom: 6, fontSize: 10.5, fontWeight: "700", color: "#FFFFFF", backgroundColor: "rgba(0,0,0,0.6)", paddingHorizontal: 6, paddingVertical: 2, borderRadius: 6, overflow: "hidden" },
    productTitle: { fontSize: 13, color: ui.text, marginTop: 6, lineHeight: 17 },
    productPrice: { fontSize: 14, fontWeight: "800", color: ui.text, marginTop: 2 },

    trendHead: { flexDirection: "row", alignItems: "flex-start", gap: 6 },
    chips: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
    chip: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      height: 34,
      paddingHorizontal: 13,
      borderRadius: 17,
      borderWidth: 1,
      borderColor: ui.border,
      backgroundColor: ui.card,
      maxWidth: "100%",
    },
    chipRank: { fontSize: 12, fontWeight: "700", color: ui.faint },
    chipText: { fontSize: 13.5, color: ui.text, flexShrink: 1 },
    miniReason: { fontSize: 11, color: ui.accent, fontWeight: "600", marginTop: 1 },
  });
}
