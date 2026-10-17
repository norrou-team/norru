import React, { useCallback, useEffect, useMemo, useState } from "react";
import { ActivityIndicator, Image, Modal, Pressable, ScrollView, StyleSheet, Text, TextInput, View, useWindowDimensions, Platform } from "react-native";
import { ProductThumb } from "../components/common/ProductThumb";
import { Ionicons, MaterialCommunityIcons } from "@expo/vector-icons";
import { SafeAreaView, useSafeAreaInsets } from "react-native-safe-area-context";

import { apiGetJson } from "../api/http";
import { dropHidden, useCatalogSync } from "../context/CatalogSyncContext";
import { endpoints } from "../api/endpoints";
import { listLiveEvents, type LiveCommerceEvent } from "../api/liveCommerce";
import { useAuth } from "../auth/AuthContext";
import { useCurrency, type DisplayCurrency } from "../context/CurrencyContext";
import { useFavorites } from "../context/FavoritesContext";
import { useTheme } from "../context/ThemeContext";
import { resolvePublicMediaUrl } from "../config/api";
import { useDeliveryEtas } from "../modules/delivery/deliveryEta";
import { nouruUi, tileColor, type NouruUi } from "../theme/nouruUi";
import type { Product } from "../types/Product";
import SearchSuggestOverlay from "../components/search/SearchSuggestOverlay";
import { SkeletonList } from "../components/common/SkeletonBlocks";

type SearchResponse = {
  success: boolean;
  products?: Product[];
  suggestions?: string[];
  categories?: string[];
  sizes?: string[];
  total_results?: number;
  page?: number;
  limit?: number;
};
type StoreRow = { id: number; name: string; city?: string; country_name?: string; products?: number; rating?: number; reviews?: number; logo_url?: string | null; type_name?: string };
type SortKey = "relevance" | "price_asc" | "price_desc" | "rating";
type TabKey = "products" | "stores" | "live";

type Props = {
  initialQuery: string;
  onBack: () => void;
  onOpenProduct: (product: Product) => void;
  onOpenBoutique?: (boutique: { id: string; name: string }) => void;
  onOpenLive?: () => void;
  onOpenAssistant?: (question?: string) => void;
};

const PAGE_SIZE = 12;
const SORTS: Array<{ key: SortKey; label: string }> = [
  { key: "relevance", label: "Pertinence" },
  { key: "price_asc", label: "Prix croissant" },
  { key: "price_desc", label: "Prix décroissant" },
  { key: "rating", label: "Mieux notés" },
];

function sourceCurrency(product: Product): DisplayCurrency {
  const value = String(product.currency || "CDF").toUpperCase();
  return value === "CDF" || value === "EUR" ? value : "USD";
}

export default function SearchResultsScreen({ initialQuery, onBack, onOpenProduct, onOpenBoutique, onOpenLive, onOpenAssistant }: Props) {
  const { width } = useWindowDimensions();
  const insets = useSafeAreaInsets();
  const { mode } = useTheme();
  const ui = useMemo(() => nouruUi(mode === "dark"), [mode]);
  const styles = useMemo(() => makeStyles(ui), [ui]);
  const { sessionId } = useAuth();
  const { formatPriceFromRaw, displayCurrency } = useCurrency();
  const favorites = useFavorites();
  const { hidden: hiddenProducts } = useCatalogSync();

  const [query, setQuery] = useState(initialQuery);
  // Même écran d'autocomplétion que l'accueil : toucher la barre l'ouvre avec la recherche en cours.
  const [suggestOpen, setSuggestOpen] = useState(false);
  const searchInputRef = React.useRef<TextInput>(null);
  const [submittedQuery, setSubmittedQuery] = useState(initialQuery.trim());
  const [tab, setTab] = useState<TabKey>("products");
  const [rawProducts, setProducts] = useState<Product[]>([]);
  const products = useMemo(() => dropHidden(rawProducts, hiddenProducts) ?? rawProducts, [rawProducts, hiddenProducts]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [totalResults, setTotalResults] = useState(0);
  const [sizes, setSizes] = useState<string[]>([]);
  const [categories, setCategories] = useState<string[]>([]);
  const [page, setPage] = useState(1);

  // Filtres
  const [sort, setSort] = useState<SortKey>("relevance");
  const [category, setCategory] = useState("all");
  const [size, setSize] = useState("");
  const [minPrice, setMinPrice] = useState("");
  const [maxPrice, setMaxPrice] = useState("");
  const [tomorrowOnly, setTomorrowOnly] = useState(false);
  const [sheet, setSheet] = useState<null | "filters" | "price" | "size" | "sort">(null);
  const [draftMin, setDraftMin] = useState("");
  const [draftMax, setDraftMax] = useState("");

  const priceActive = minPrice !== "" || maxPrice !== "";
  const activeFilters = (priceActive ? 1 : 0) + (size ? 1 : 0) + (tomorrowOnly ? 1 : 0) + (category !== "all" ? 1 : 0);

  const etaOf = useDeliveryEtas(products.map((p) => ({ boutiqueId: p.boutiqueId, boutiqueName: p.boutiqueName })));
  const visible = useMemo(
    () => (tomorrowOnly ? products.filter((p) => { const e = etaOf({ boutiqueId: p.boutiqueId, boutiqueName: p.boutiqueName }); return !!e && e.daysMax <= 1; }) : products),
    [products, tomorrowOnly, etaOf]
  );

  const runSearch = useCallback((next?: string) => {
    const normalized = (next ?? query).trim();
    setQuery(normalized);
    if (normalized.length < 2) { setError("Saisissez au moins 2 caractères pour lancer une recherche."); return; }
    setSubmittedQuery(normalized);
    setPage(1);
    setError(null);
  }, [query]);

  // Produits
  useEffect(() => {
    let cancelled = false;
    if (submittedQuery.length < 2) {
      setLoading(false); setProducts([]); setTotalResults(0);
      setError("Saisissez au moins 2 caractères pour lancer une recherche.");
      return () => { cancelled = true; };
    }
    setLoading(true);
    setError(null);
    const params = new URLSearchParams({ q: submittedQuery, page: String(page), limit: String(PAGE_SIZE), sort });
    if (category !== "all") params.set("category", category);
    if (size) params.set("size", size);
    if (minPrice) params.set("min_price", minPrice);
    if (maxPrice) params.set("max_price", maxPrice);
    if (minPrice || maxPrice) params.set("price_currency", displayCurrency);
    void apiGetJson<SearchResponse>(`${endpoints.products.smartSearch.path}?${params.toString()}`, {
      sessionId,
      timeoutMs: 12000,
      cacheKey: `search.v2.${params.toString()}`,
      cacheTtlMs: 2 * 60 * 1000,
      staleTtlMs: 24 * 60 * 60 * 1000,
      cacheMode: "network-first",
    }).then((response) => {
      if (cancelled) return;
      if (!response.ok || !response.data.success) {
        if (page === 1) setProducts([]);
        setError("La recherche est momentanément indisponible.");
        return;
      }
      const next = response.data.products ?? [];
      setProducts((current) => {
        if (page === 1) return next;
        const existing = new Set(current.map((p) => String(p.id)));
        return [...current, ...next.filter((p) => !existing.has(String(p.id)))];
      });
      setSizes(response.data.sizes ?? []);
      setCategories(response.data.categories ?? []);
      setTotalResults(Number(response.data.total_results ?? next.length));
    }).finally(() => { if (!cancelled) setLoading(false); });
    return () => { cancelled = true; };
  }, [category, displayCurrency, maxPrice, minPrice, page, sessionId, size, sort, submittedQuery]);

  // Boutiques
  const [stores, setStores] = useState<StoreRow[]>([]);
  const [storesLoading, setStoresLoading] = useState(false);
  useEffect(() => {
    if (tab !== "stores" || submittedQuery.length < 2) return;
    let cancelled = false;
    setStoresLoading(true);
    void apiGetJson<{ success?: boolean; boutiques?: StoreRow[] }>(`${endpoints.stores.listStores.path}?search=${encodeURIComponent(submittedQuery)}&limit=30`, { timeoutMs: 10000, cacheKey: `search.stores.${submittedQuery.toLowerCase()}`, cacheTtlMs: 120000, cacheMode: "network-first" })
      .then((res) => { if (!cancelled && res.ok) setStores(res.data.boutiques ?? []); })
      .finally(() => { if (!cancelled) setStoresLoading(false); });
    return () => { cancelled = true; };
  }, [tab, submittedQuery]);

  // Lives en direct qui correspondent
  const [lives, setLives] = useState<LiveCommerceEvent[]>([]);
  const [livesLoading, setLivesLoading] = useState(false);
  useEffect(() => {
    if (tab !== "live") return;
    let cancelled = false;
    setLivesLoading(true);
    void listLiveEvents({ status: "live" }, { sessionId, timeoutMs: 9000 })
      .then((res) => { if (!cancelled && res.ok && res.data.success) setLives(res.data.lives || []); })
      .finally(() => { if (!cancelled) setLivesLoading(false); });
    return () => { cancelled = true; };
  }, [tab, sessionId]);
  const matchingLives = useMemo(() => {
    const q = submittedQuery.toLowerCase();
    const words = q.split(/\s+/).filter((w) => w.length > 1);
    return lives.filter((l) => {
      const hay = `${l.title} ${l.category} ${(l.products || []).map((p) => p.title).join(" ")}`.toLowerCase();
      return words.length === 0 || words.some((w) => hay.includes(w));
    });
  }, [lives, submittedQuery]);

  const hasMore = products.length < totalResults;
  const cardWidth = Math.floor((Math.min(width, 1120) - 32 - 10) / 2);
  const sortLabel = SORTS.find((s) => s.key === sort)?.label ?? "Pertinence";
  const resetAll = () => { setCategory("all"); setSize(""); setMinPrice(""); setMaxPrice(""); setTomorrowOnly(false); setPage(1); };
  const openPrice = () => { setDraftMin(minPrice); setDraftMax(maxPrice); setSheet("price"); };

  // La navigation (RootTabs) ajoute déjà la marge du haut : pas de seconde marge ici.
  return (
    <SafeAreaView style={styles.safe} edges={["left", "right"]}>
      <SearchSuggestOverlay
        visible={suggestOpen}
        isDark={mode === "dark"}
        sessionId={sessionId}
        initialQuery={query}
        onClose={() => setSuggestOpen(false)}
        onSubmit={(q) => { setSuggestOpen(false); runSearch(q); }}
        onOpenProduct={(p) => {
          setSuggestOpen(false);
          onOpenProduct({ id: p.id, title: p.title, price: p.price, priceValue: p.priceValue, oldPriceValue: p.oldPriceValue, currency: p.currency, image: p.image, images: p.image ? [p.image] : [], rating: 0, ratingCount: 0, category: p.category, boutiqueName: p.boutiqueName });
        }}
        onOpenBoutique={(b) => { setSuggestOpen(false); onOpenBoutique?.({ id: b.id, name: b.name }); }}
        onAskAi={onOpenAssistant ? (q) => { setSuggestOpen(false); onOpenAssistant(q || undefined); } : undefined}
      />
      <View style={styles.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" style={styles.roundBtn} onPress={onBack}>
          <Ionicons name="chevron-back" size={19} color={ui.ink} />
        </Pressable>
        <View style={styles.searchBox}>
          <Ionicons name="search-outline" size={16} color={ui.muted} />
          <TextInput
            ref={searchInputRef}
            value={query}
            onChangeText={setQuery}
            onFocus={() => { searchInputRef.current?.blur(); setSuggestOpen(true); }}
            onSubmitEditing={() => runSearch()}
            returnKeyType="search"
            style={styles.searchInput}
            placeholder="Rechercher un produit, une boutique…"
            placeholderTextColor={ui.faint}
          />
          {query.length > 0 ? (
            <Pressable accessibilityRole="button" accessibilityLabel="Effacer" hitSlop={8} onPress={() => setQuery("")}>
              <Ionicons name="close-circle" size={16} color={ui.faint} />
            </Pressable>
          ) : null}
        </View>
      </View>

      <View style={styles.tabs}>
        {([["products", "Produits"], ["stores", "Boutiques"], ["live", "En direct"]] as const).map(([key, label]) => (
          <Pressable key={key} accessibilityRole="tab" accessibilityState={{ selected: tab === key }} onPress={() => setTab(key)} style={styles.tab}>
            <Text style={[styles.tabText, tab === key && styles.tabTextOn]}>{label}</Text>
            <View style={[styles.tabBar, tab === key && styles.tabBarOn]} />
          </Pressable>
        ))}
      </View>

      <ScrollView contentContainerStyle={[styles.content, { paddingBottom: insets.bottom + 40 }]} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
        {tab === "products" ? (
          <>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filterRow} style={{ marginHorizontal: -16, flexGrow: 0 }}>
              <Pressable accessibilityRole="button" onPress={() => setSheet("filters")} style={[styles.filterChip, styles.filterChipDark]}>
                <Ionicons name="options-outline" size={14} color={ui.onInk} />
                <Text style={[styles.filterText, { color: ui.onInk }]}>{activeFilters > 0 ? `Filtres · ${activeFilters}` : "Filtres"}</Text>
              </Pressable>
              <Pressable accessibilityRole="button" onPress={openPrice} style={[styles.filterChip, priceActive && styles.filterChipOn]}>
                <Text style={styles.filterText}>{priceActive ? `${minPrice || "0"} – ${maxPrice || "∞"}` : "Prix"}</Text>
                <Ionicons name="chevron-down" size={13} color={ui.ink} />
              </Pressable>
              <Pressable accessibilityRole="button" onPress={() => setSheet("size")} style={[styles.filterChip, !!size && styles.filterChipOn]}>
                <Text style={styles.filterText}>{size ? `Taille ${size}` : "Taille"}</Text>
                <Ionicons name="chevron-down" size={13} color={ui.ink} />
              </Pressable>
              <Pressable accessibilityRole="button" accessibilityState={{ selected: tomorrowOnly }} onPress={() => setTomorrowOnly((v) => !v)} style={[styles.filterChip, tomorrowOnly && styles.filterChipOn]}>
                <Text style={styles.filterText}>Livré demain</Text>
              </Pressable>
            </ScrollView>

            <View style={styles.resultsHead}>
              <Text style={styles.resultsTitle} numberOfLines={1}>Résultats pour <Text style={styles.resultsQuery}>« {submittedQuery || query || "…"} »</Text></Text>
              <Pressable accessibilityRole="button" onPress={() => setSheet("sort")} style={styles.sortBtn}>
                <Text style={styles.sortText}>{sortLabel}</Text>
                <Ionicons name="chevron-down" size={14} color={ui.ink} />
              </Pressable>
            </View>
            {!loading && !error ? <Text style={styles.count}>{`${tomorrowOnly ? visible.length : totalResults} produit${(tomorrowOnly ? visible.length : totalResults) === 1 ? "" : "s"}`}</Text> : null}

            {loading && products.length === 0 ? <SkeletonList rows={6} avatar={84} style={{ paddingHorizontal: 4 }} /> : null}
            {!loading && error ? (
              <View style={styles.state}>
                <Ionicons name="cloud-offline-outline" size={36} color={ui.faint} />
                <Text style={styles.stateText}>{error}</Text>
                <Pressable style={styles.primaryBtn} onPress={() => runSearch(submittedQuery)}><Text style={styles.primaryBtnText}>Réessayer</Text></Pressable>
              </View>
            ) : null}
            {!loading && !error && visible.length === 0 ? (
              <View style={styles.state}>
                <Ionicons name="search-outline" size={38} color={ui.faint} />
                <Text style={styles.emptyTitle}>Aucun produit trouvé</Text>
                <Text style={styles.stateText}>{activeFilters > 0 ? "Essayez avec moins de filtres." : "Essayez un autre nom, une marque ou une catégorie."}</Text>
                {activeFilters > 0 ? <Pressable style={styles.primaryBtn} onPress={resetAll}><Text style={styles.primaryBtnText}>Effacer les filtres</Text></Pressable> : null}
              </View>
            ) : null}

            <View style={styles.grid}>
              {visible.map((product) => {
                const image = resolvePublicMediaUrl(product.images?.[0] || product.image);
                const eta = etaOf({ boutiqueId: product.boutiqueId, boutiqueName: product.boutiqueName });
                const liked = favorites.isFavorite(product.id);
                return (
                  <Pressable key={String(product.id)} accessibilityRole="button" onPress={() => onOpenProduct(product)} style={{ width: cardWidth }}>
                    <View style={[styles.imageShell, { backgroundColor: tileColor(ui, product.id) }]}>
                      {image ? <ProductThumb uri={image} style={StyleSheet.absoluteFill} /> : <Ionicons name="image-outline" size={34} color={ui.faint} />}
                      <Pressable accessibilityRole="button" accessibilityLabel={liked ? "Retirer des favoris" : "Ajouter aux favoris"} hitSlop={6} onPress={() => void favorites.toggle(product.id)} style={styles.heart}>
                        <Ionicons name={liked ? "heart" : "heart-outline"} size={16} color={liked ? ui.accent : "#141414"} />
                      </Pressable>
                    </View>
                    <Text style={styles.shop} numberOfLines={1}>{product.boutiqueName || product.brandName || "Boutique Nourú"}</Text>
                    <Text style={styles.productName} numberOfLines={2}>{product.title || product.name}</Text>
                    <Text style={styles.price}>{formatPriceFromRaw(product.priceValue ?? product.price, sourceCurrency(product))}</Text>
                    {eta ? (
                      <View style={styles.etaRow}>
                        <MaterialCommunityIcons name="truck-delivery-outline" size={14} color={ui.ok} />
                        <Text style={styles.etaText} numberOfLines={1}>{eta.label}</Text>
                      </View>
                    ) : null}
                  </Pressable>
                );
              })}
            </View>
            {!loading && !error && hasMore ? (
              <Pressable accessibilityRole="button" style={styles.moreBtn} onPress={() => setPage((p) => p + 1)}>
                <Text style={styles.moreText}>Afficher plus de produits</Text>
              </Pressable>
            ) : null}
            {loading && products.length > 0 ? <ActivityIndicator style={{ marginTop: 18 }} color={ui.accent} /> : null}
          </>
        ) : null}

        {tab === "stores" ? (
          <View style={{ gap: 12, paddingTop: 8 }}>
            {storesLoading && stores.length === 0 ? <View style={styles.state}><ActivityIndicator color={ui.accent} /></View> : null}
            {!storesLoading && stores.length === 0 ? <View style={styles.state}><Text style={styles.emptyTitle}>Aucune boutique trouvée</Text><Text style={styles.stateText}>Essayez le nom d'une boutique ou d'une catégorie.</Text></View> : null}
            {stores.map((s) => {
              const logo = resolvePublicMediaUrl(s.logo_url || "");
              return (
                <Pressable key={s.id} accessibilityRole="button" onPress={() => onOpenBoutique?.({ id: String(s.id), name: s.name })} style={styles.storeRow}>
                  <View style={[styles.storeLogo, { backgroundColor: tileColor(ui, s.id) }]}>
                    {logo ? <Image source={{ uri: logo }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Text style={styles.storeInitial}>{s.name.replace("@", "").charAt(0).toUpperCase()}</Text>}
                  </View>
                  <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
                    <Text style={styles.storeName} numberOfLines={1}>{s.name}</Text>
                    <Text style={styles.storeMeta} numberOfLines={1}>{[s.type_name, s.city].filter(Boolean).join(" · ")}</Text>
                    <Text style={styles.storeMeta}>{`${s.products ?? 0} produit${(s.products ?? 0) > 1 ? "s" : ""}${s.reviews ? ` · ${Number(s.rating || 0).toFixed(1)} ★ (${s.reviews})` : ""}`}</Text>
                  </View>
                  <Ionicons name="chevron-forward" size={16} color={ui.faint} />
                </Pressable>
              );
            })}
          </View>
        ) : null}

        {tab === "live" ? (
          <View style={{ gap: 12, paddingTop: 8 }}>
            {livesLoading && lives.length === 0 ? <View style={styles.state}><ActivityIndicator color={ui.accent} /></View> : null}
            {!livesLoading && matchingLives.length === 0 ? <View style={styles.state}><Ionicons name="radio-outline" size={36} color={ui.faint} /><Text style={styles.emptyTitle}>Aucun live pour cette recherche</Text><Text style={styles.stateText}>Les lives en cours qui présentent ces produits apparaissent ici.</Text></View> : null}
            {matchingLives.map((l) => (
              <Pressable key={l.id} accessibilityRole="button" onPress={() => onOpenLive?.()} style={styles.storeRow}>
                <View style={[styles.storeLogo, { backgroundColor: ui.accent }]}>
                  <Ionicons name="radio" size={20} color="#FFFFFF" />
                </View>
                <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
                  <Text style={styles.storeName} numberOfLines={1}>{l.title}</Text>
                  <Text style={styles.storeMeta} numberOfLines={1}>{`En direct · ${l.stats?.viewers ?? 0} spectateur${(l.stats?.viewers ?? 0) > 1 ? "s" : ""}`}</Text>
                  <Text style={styles.storeMeta} numberOfLines={1}>{`${(l.products || []).length} produit${(l.products || []).length > 1 ? "s" : ""} présenté${(l.products || []).length > 1 ? "s" : ""}`}</Text>
                </View>
                <Ionicons name="chevron-forward" size={16} color={ui.faint} />
              </Pressable>
            ))}
          </View>
        ) : null}
      </ScrollView>

      {/* Feuilles de choix */}
      <Modal visible={sheet !== null} transparent animationType="slide" onRequestClose={() => setSheet(null)}>
        <View style={styles.backdrop}>
          <Pressable style={StyleSheet.absoluteFill} onPress={() => setSheet(null)} />
          <View style={[styles.sheet, { paddingBottom: insets.bottom + 18 }]}>
            <View style={styles.handle} />
            {sheet === "sort" ? (
              <>
                <Text style={styles.sheetTitle}>Trier par</Text>
                {SORTS.map((s) => (
                  <Pressable key={s.key} accessibilityRole="button" onPress={() => { setSort(s.key); setPage(1); setSheet(null); }} style={styles.optionRow}>
                    <Text style={[styles.optionText, sort === s.key && { fontWeight: "800" }]}>{s.label}</Text>
                    {sort === s.key ? <Ionicons name="checkmark" size={18} color={ui.accent} /> : null}
                  </Pressable>
                ))}
              </>
            ) : null}
            {sheet === "size" ? (
              <>
                <Text style={styles.sheetTitle}>Taille</Text>
                {sizes.length === 0 ? <Text style={styles.stateText}>Aucune taille renseignée pour ces produits.</Text> : (
                  <View style={styles.sizeWrap}>
                    {sizes.map((s) => (
                      <Pressable key={s} accessibilityRole="button" onPress={() => { setSize(size === s ? "" : s); setPage(1); setSheet(null); }} style={[styles.sizeChip, size === s && styles.sizeChipOn]}>
                        <Text style={[styles.sizeText, size === s && { color: ui.onInk }]}>{s}</Text>
                      </Pressable>
                    ))}
                  </View>
                )}
                {size ? <Pressable style={styles.linkBtn} onPress={() => { setSize(""); setPage(1); setSheet(null); }}><Text style={styles.linkText}>Effacer la taille</Text></Pressable> : null}
              </>
            ) : null}
            {sheet === "price" ? (
              <>
                <Text style={styles.sheetTitle}>{`Prix (${displayCurrency})`}</Text>
                <View style={styles.priceRow}>
                  <TextInput value={draftMin} onChangeText={(v) => setDraftMin(v.replace(/[^\d.]/g, ""))} keyboardType="numeric" placeholder="Minimum" placeholderTextColor={ui.faint} style={styles.priceInput} />
                  <Text style={styles.stateText}>à</Text>
                  <TextInput value={draftMax} onChangeText={(v) => setDraftMax(v.replace(/[^\d.]/g, ""))} keyboardType="numeric" placeholder="Maximum" placeholderTextColor={ui.faint} style={styles.priceInput} />
                </View>
                <View style={styles.sheetActions}>
                  <Pressable style={styles.secondaryBtn} onPress={() => { setMinPrice(""); setMaxPrice(""); setPage(1); setSheet(null); }}><Text style={styles.secondaryBtnText}>Effacer</Text></Pressable>
                  <Pressable style={[styles.primaryBtn, { flex: 1 }]} onPress={() => { setMinPrice(draftMin); setMaxPrice(draftMax); setPage(1); setSheet(null); }}><Text style={styles.primaryBtnText}>Appliquer</Text></Pressable>
                </View>
              </>
            ) : null}
            {sheet === "filters" ? (
              <>
                <Text style={styles.sheetTitle}>Filtres</Text>
                <Pressable accessibilityRole="button" onPress={() => setTomorrowOnly((v) => !v)} style={styles.optionRow}>
                  <Text style={styles.optionText}>Livré demain</Text>
                  <Ionicons name={tomorrowOnly ? "checkbox" : "square-outline"} size={20} color={tomorrowOnly ? ui.accent : ui.faint} />
                </Pressable>
                <Pressable accessibilityRole="button" onPress={openPrice} style={styles.optionRow}>
                  <Text style={styles.optionText}>Prix</Text>
                  <Text style={styles.optionValue}>{priceActive ? `${minPrice || "0"} – ${maxPrice || "∞"}` : "Tous"}</Text>
                </Pressable>
                <Pressable accessibilityRole="button" onPress={() => setSheet("size")} style={styles.optionRow}>
                  <Text style={styles.optionText}>Taille</Text>
                  <Text style={styles.optionValue}>{size || "Toutes"}</Text>
                </Pressable>
                {categories.length > 0 ? (
                  <>
                    <Text style={[styles.optionText, { fontWeight: "800", marginTop: 6 }]}>Catégorie</Text>
                    <View style={styles.sizeWrap}>
                      {["all", ...categories].map((c) => (
                        <Pressable key={c} accessibilityRole="button" onPress={() => { setCategory(c); setPage(1); }} style={[styles.sizeChip, category === c && styles.sizeChipOn]}>
                          <Text style={[styles.sizeText, category === c && { color: ui.onInk }]}>{c === "all" ? "Toutes" : c}</Text>
                        </Pressable>
                      ))}
                    </View>
                  </>
                ) : null}
                <View style={styles.sheetActions}>
                  <Pressable style={styles.secondaryBtn} onPress={resetAll}><Text style={styles.secondaryBtnText}>Tout effacer</Text></Pressable>
                  <Pressable style={[styles.primaryBtn, { flex: 1 }]} onPress={() => setSheet(null)}><Text style={styles.primaryBtnText}>Voir les résultats</Text></Pressable>
                </View>
              </>
            ) : null}
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

function makeStyles(ui: NouruUi) {
  return StyleSheet.create({
    safe: { flex: 1, backgroundColor: ui.bg },
    header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 16, paddingTop: 4, paddingBottom: 6 },
    roundBtn: { width: 36, height: 36, borderRadius: 18, borderWidth: 1, borderColor: ui.border, backgroundColor: ui.card, alignItems: "center", justifyContent: "center" },
    searchBox: { flex: 1, height: 38, flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 13, backgroundColor: ui.soft, borderRadius: 19 },
    searchInput: { flex: 1, color: ui.ink, fontSize: 14.5, paddingVertical: 0, height: 36, ...(Platform.OS === "web" ? ({ outlineStyle: "none" } as object) : null) },
    tabs: { flexDirection: "row", gap: 22, paddingHorizontal: 16, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: ui.border },
    tab: { paddingTop: 4 },
    tabText: { color: ui.muted, fontSize: 14, fontWeight: "600", paddingBottom: 8 },
    tabTextOn: { color: ui.ink, fontWeight: "800" },
    tabBar: { height: 2.5, borderRadius: 2, backgroundColor: "transparent" },
    tabBarOn: { backgroundColor: ui.accent },
    content: { paddingHorizontal: 16, paddingTop: 10 },
    filterRow: { gap: 8, paddingHorizontal: 16, paddingBottom: 2 },
    filterChip: { flexDirection: "row", alignItems: "center", gap: 5, height: 32, paddingHorizontal: 12, borderRadius: 16, borderWidth: 1, borderColor: ui.border, backgroundColor: ui.card },
    filterChipDark: { backgroundColor: ui.ink, borderColor: ui.ink },
    filterChipOn: { borderColor: ui.ink, borderWidth: 1.5 },
    filterText: { color: ui.ink, fontSize: 13, fontWeight: "700" },
    resultsHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 10, marginTop: 12 },
    resultsTitle: { flex: 1, color: ui.muted, fontSize: 14 },
    resultsQuery: { color: ui.ink, fontWeight: "800" },
    sortBtn: { flexDirection: "row", alignItems: "center", gap: 3, minHeight: 30 },
    sortText: { color: ui.ink, fontSize: 13, fontWeight: "700" },
    count: { color: ui.muted, fontSize: 12, marginTop: 0 },
    grid: { flexDirection: "row", flexWrap: "wrap", columnGap: 10, rowGap: 16, marginTop: 12 },
    imageShell: { width: "100%", aspectRatio: 1, borderRadius: 14, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    heart: { position: "absolute", top: 8, right: 8, width: 30, height: 30, borderRadius: 15, backgroundColor: "#FFFFFF", alignItems: "center", justifyContent: "center" },
    shop: { color: ui.muted, fontSize: 11.5, marginTop: 7 },
    productName: { color: ui.ink, fontSize: 13.5, fontWeight: "500", lineHeight: 18, marginTop: 1 },
    price: { color: ui.ink, fontSize: 15, fontWeight: "800", marginTop: 3 },
    etaRow: { flexDirection: "row", alignItems: "center", gap: 4, marginTop: 3 },
    etaText: { color: ui.ok, fontSize: 11.5, fontWeight: "700", flexShrink: 1 },
    state: { minHeight: 200, alignItems: "center", justifyContent: "center", gap: 10, paddingHorizontal: 24 },
    stateText: { color: ui.muted, textAlign: "center", fontSize: 13.5, lineHeight: 19 },
    emptyTitle: { color: ui.ink, fontSize: 16, fontWeight: "800", textAlign: "center" },
    primaryBtn: { minHeight: 42, paddingHorizontal: 20, borderRadius: 21, backgroundColor: ui.accent, alignItems: "center", justifyContent: "center" },
    primaryBtnText: { color: "#FFFFFF", fontSize: 14, fontWeight: "800" },
    secondaryBtn: { minHeight: 42, paddingHorizontal: 18, borderRadius: 21, borderWidth: 1, borderColor: ui.border, alignItems: "center", justifyContent: "center" },
    secondaryBtnText: { color: ui.ink, fontSize: 14, fontWeight: "700" },
    moreBtn: { alignSelf: "center", marginTop: 20, minHeight: 40, paddingHorizontal: 20, borderRadius: 20, borderWidth: 1, borderColor: ui.ink, alignItems: "center", justifyContent: "center" },
    moreText: { color: ui.ink, fontSize: 13.5, fontWeight: "700" },
    storeRow: { flexDirection: "row", alignItems: "center", gap: 12, padding: 10, borderRadius: 14, borderWidth: 1, borderColor: ui.border, backgroundColor: ui.card },
    storeLogo: { width: 46, height: 46, borderRadius: 12, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    storeInitial: { color: ui.ink, fontSize: 18, fontWeight: "800" },
    storeName: { color: ui.ink, fontSize: 14.5, fontWeight: "800" },
    storeMeta: { color: ui.muted, fontSize: 12 },
    backdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.45)", justifyContent: "flex-end" },
    sheet: { backgroundColor: ui.bg, borderTopLeftRadius: 22, borderTopRightRadius: 22, paddingHorizontal: 18, paddingTop: 10, gap: 4 },
    handle: { alignSelf: "center", width: 38, height: 4, borderRadius: 2, backgroundColor: ui.border, marginBottom: 8 },
    sheetTitle: { color: ui.ink, fontSize: 17, fontWeight: "800", marginBottom: 4 },
    optionRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", minHeight: 46, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: ui.border },
    optionText: { color: ui.ink, fontSize: 14.5 },
    optionValue: { color: ui.muted, fontSize: 13.5 },
    sizeWrap: { flexDirection: "row", flexWrap: "wrap", gap: 8, paddingVertical: 6 },
    sizeChip: { minWidth: 44, height: 34, paddingHorizontal: 12, borderRadius: 17, borderWidth: 1, borderColor: ui.border, alignItems: "center", justifyContent: "center" },
    sizeChipOn: { backgroundColor: ui.ink, borderColor: ui.ink },
    sizeText: { color: ui.ink, fontSize: 13, fontWeight: "700" },
    priceRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 8 },
    priceInput: { flex: 1, height: 42, borderRadius: 12, backgroundColor: ui.soft, paddingHorizontal: 13, color: ui.ink, fontSize: 14.5 },
    sheetActions: { flexDirection: "row", gap: 10, marginTop: 12 },
    linkBtn: { alignSelf: "center", paddingVertical: 10 },
    linkText: { color: ui.accent, fontSize: 14, fontWeight: "800" },
  });
}
