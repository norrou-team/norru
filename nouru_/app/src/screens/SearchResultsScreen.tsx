import React, { useCallback, useEffect, useMemo, useState } from "react";
import { ActivityIndicator, Image, Pressable, ScrollView, StyleSheet, Text, TextInput, View, useWindowDimensions } from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { SafeAreaView } from "react-native-safe-area-context";

import { apiGetJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";
import { useCurrency, type DisplayCurrency } from "../context/CurrencyContext";
import { resolvePublicMediaUrl } from "../config/api";
import type { Product } from "../types/Product";

type SearchResponse = {
  success: boolean;
  products?: Product[];
  suggestions?: string[];
  categories?: string[];
  total_results?: number;
  page?: number;
  limit?: number;
};
type SortKey = "relevance" | "price_asc" | "price_desc" | "rating";

type Props = {
  initialQuery: string;
  onBack: () => void;
  onOpenProduct: (product: Product) => void;
};

const PAGE_SIZE = 12;

function sourceCurrency(product: Product): DisplayCurrency {
  const value = String(product.currency || "CDF").toUpperCase();
  return value === "CDF" || value === "EUR" ? value : "USD";
}

export default function SearchResultsScreen({ initialQuery, onBack, onOpenProduct }: Props) {
  const { width } = useWindowDimensions();
  const { sessionId } = useAuth();
  const { formatPriceFromRaw } = useCurrency();
  const [query, setQuery] = useState(initialQuery);
  const [submittedQuery, setSubmittedQuery] = useState(initialQuery.trim());
  const [products, setProducts] = useState<Product[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [suggestions, setSuggestions] = useState<string[]>([]);
  const [serverCategories, setServerCategories] = useState<string[]>([]);
  const [totalResults, setTotalResults] = useState(0);
  const [category, setCategory] = useState("all");
  const [sort, setSort] = useState<SortKey>("relevance");
  const [page, setPage] = useState(1);

  const runSearch = useCallback((nextQuery?: string) => {
    const normalized = (nextQuery ?? query).trim();
    if (normalized.length < 2) {
      setQuery(normalized);
      setError("Saisissez au moins 2 caractères pour lancer une recherche.");
      return;
    }
    setQuery(normalized);
    setSubmittedQuery(normalized);
    setPage(1);
    setError(null);
  }, [query]);

  useEffect(() => {
    let cancelled = false;
    if (submittedQuery.length < 2) {
      setLoading(false);
      setProducts([]);
      setSuggestions([]);
      setTotalResults(0);
      setError("Saisissez au moins 2 caractères pour lancer une recherche.");
      return () => { cancelled = true; };
    }
    setLoading(true);
    setError(null);
    const params = new URLSearchParams({
      q: submittedQuery,
      page: String(page),
      limit: String(PAGE_SIZE),
      sort: sort === "relevance" ? "relevance" : sort,
    });
    if (category !== "all") params.set("category", category);
    void apiGetJson<SearchResponse>(`${endpoints.products.smartSearch.path}?${params.toString()}`, {
      sessionId,
      timeoutMs: 12000,
      cacheKey: `search.results.${submittedQuery.toLowerCase()}.${category}.${sort}.${page}`,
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
      const nextProducts = response.data.products ?? [];
      setProducts((current) => {
        if (page === 1) return nextProducts;
        const existing = new Set(current.map((product) => String(product.id)));
        return [...current, ...nextProducts.filter((product) => !existing.has(String(product.id)))];
      });
      setSuggestions(response.data.suggestions ?? []);
      setServerCategories(response.data.categories ?? []);
      setTotalResults(Number(response.data.total_results ?? nextProducts.length));
    }).finally(() => {
      if (!cancelled) setLoading(false);
    });
    return () => { cancelled = true; };
  }, [category, page, sessionId, sort, submittedQuery]);

  const categories = useMemo(() => serverCategories.length > 0
    ? serverCategories
    : Array.from(new Set(products.map((p) => (p.category || "Autres").trim()).filter(Boolean))), [products, serverCategories]);
  const filtered = products;
  const visible = filtered;
  const hasMore = products.length < totalResults;
  const cardWidth = Math.max(150, Math.floor((width - 44) / 2));
  const sortLabel = sort === "relevance" ? "Pertinence" : sort === "price_asc" ? "Prix croissant" : sort === "price_desc" ? "Prix décroissant" : "Mieux notés";
  const cycleSort = () => setSort((current) => current === "relevance" ? "price_asc" : current === "price_asc" ? "price_desc" : current === "price_desc" ? "rating" : "relevance");

  return (
    <SafeAreaView style={styles.safe} edges={["top"]}>
      <View style={styles.header}>
        <Pressable style={styles.iconButton} onPress={onBack}><Ionicons name="arrow-back" size={22} color="#F8FAFC" /></Pressable>
        <View style={styles.searchBox}>
          <Ionicons name="search" size={18} color="#94A3B8" />
          <TextInput value={query} onChangeText={setQuery} onSubmitEditing={() => runSearch()} returnKeyType="search" style={styles.searchInput} placeholder="Rechercher un produit..." placeholderTextColor="#64748B" />
          <Pressable onPress={() => runSearch()}><Ionicons name="arrow-forward-circle" size={24} color="#A855F7" /></Pressable>
        </View>
      </View>

      <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
        <View style={styles.titleRow}>
          <View style={{ flex: 1 }}><Text style={styles.title}>Résultats pour « {submittedQuery || query || "..."} »</Text><Text style={styles.count}>{totalResults} produit{totalResults === 1 ? "" : "s"}</Text></View>
          <Pressable style={styles.sortButton} onPress={() => { cycleSort(); setPage(1); }}><Ionicons name="swap-vertical" size={16} color="#E9D5FF" /><Text style={styles.sortText}>{sortLabel}</Text></Pressable>
        </View>

        {!loading && !error && suggestions.length > 0 ? (
          <View style={styles.suggestionBlock}>
            <Text style={styles.suggestionLabel}>Suggestions</Text>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.suggestionRow}>
              {suggestions.map((suggestion) => (
                <Pressable key={suggestion} onPress={() => runSearch(suggestion)} style={styles.suggestionChip}>
                  <Ionicons name="search-outline" size={13} color="#C4B5FD" />
                  <Text style={styles.suggestionText} numberOfLines={1}>{suggestion}</Text>
                </Pressable>
              ))}
            </ScrollView>
          </View>
        ) : null}

        {categories.length > 0 ? <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filters}>
          {["all", ...categories].map((item) => <Pressable key={item} onPress={() => { setCategory(item); setPage(1); }} style={[styles.filterChip, category === item && styles.filterChipActive]}><Text style={[styles.filterText, category === item && styles.filterTextActive]}>{item === "all" ? "Tous" : item}</Text></Pressable>)}
        </ScrollView> : null}

        {loading ? <View style={styles.state}><ActivityIndicator color="#A855F7" size="large" /><Text style={styles.stateText}>Recherche des meilleurs résultats...</Text></View> : null}
        {!loading && error ? <View style={styles.state}><Ionicons name="cloud-offline-outline" size={38} color="#F87171" /><Text style={styles.stateText}>{error}</Text><Pressable style={styles.retry} onPress={() => runSearch(submittedQuery)}><Text style={styles.retryText}>Réessayer</Text></Pressable></View> : null}
        {!loading && !error && visible.length === 0 ? <View style={styles.state}><Ionicons name="search-outline" size={42} color="#64748B" /><Text style={styles.emptyTitle}>Aucun produit trouvé</Text><Text style={styles.stateText}>Essayez un autre nom, une marque ou une catégorie.</Text></View> : null}

        <View style={styles.grid}>{visible.map((product) => {
          const image = resolvePublicMediaUrl(product.images?.[0] || product.image);
          return <Pressable key={String(product.id)} onPress={() => onOpenProduct(product)} style={[styles.card, { width: cardWidth }]}>
            <View style={styles.imageShell}>{image ? <Image source={{ uri: image }} style={styles.image} /> : <Ionicons name="image-outline" size={34} color="#64748B" />}</View>
            <Text style={styles.shop} numberOfLines={1}>{product.boutiqueName || product.brandName || "Boutique NOURU"}</Text>
            <Text style={styles.productName} numberOfLines={2}>{product.title || product.name}</Text>
            <View style={styles.cardFooter}><Text style={styles.price}>{formatPriceFromRaw(product.priceValue ?? product.price, sourceCurrency(product))}</Text><View style={styles.rating}><Ionicons name="star" size={12} color="#FBBF24" /><Text style={styles.ratingText}>{Number(product.rating || 0).toFixed(1)}</Text></View></View>
          </Pressable>;
        })}</View>
        {!loading && !error && hasMore ? <Pressable style={styles.moreButton} onPress={() => setPage((p) => p + 1)}><Text style={styles.moreText}>Afficher plus de produits</Text><Ionicons name="chevron-down" size={17} color="#FFFFFF" /></Pressable> : null}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: "#070B17" }, header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 14, paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: "rgba(148,163,184,0.14)" },
  iconButton: { width: 42, height: 42, alignItems: "center", justifyContent: "center" }, searchBox: { flex: 1, minHeight: 46, flexDirection: "row", alignItems: "center", gap: 9, paddingHorizontal: 13, backgroundColor: "#111827", borderWidth: 1, borderColor: "rgba(168,85,247,0.32)", borderRadius: 8 }, searchInput: { flex: 1, color: "#F8FAFC", fontSize: 15 },
  content: { padding: 16, paddingBottom: 110 }, titleRow: { flexDirection: "row", alignItems: "center", gap: 10 }, title: { color: "#F8FAFC", fontSize: 19, fontWeight: "900" }, count: { color: "#94A3B8", marginTop: 4 }, sortButton: { flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 10, minHeight: 38, borderRadius: 7, backgroundColor: "rgba(126,34,206,0.22)", borderWidth: 1, borderColor: "rgba(168,85,247,0.32)" }, sortText: { color: "#E9D5FF", fontSize: 11, fontWeight: "800" },
  suggestionBlock: { marginTop: 14, gap: 7 }, suggestionLabel: { color: "#94A3B8", fontSize: 11, fontWeight: "800" }, suggestionRow: { gap: 8 }, suggestionChip: { maxWidth: 220, flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 11, minHeight: 34, borderRadius: 17, backgroundColor: "#111827", borderWidth: 1, borderColor: "rgba(168,85,247,0.30)" }, suggestionText: { color: "#DDD6FE", fontSize: 12, fontWeight: "700" },
  filters: { gap: 8, paddingVertical: 16 }, filterChip: { paddingHorizontal: 14, height: 36, justifyContent: "center", borderRadius: 18, backgroundColor: "#111827", borderWidth: 1, borderColor: "#273449" }, filterChipActive: { backgroundColor: "#7E22CE", borderColor: "#C084FC" }, filterText: { color: "#94A3B8", fontSize: 12, fontWeight: "800" }, filterTextActive: { color: "#FFFFFF" },
  grid: { flexDirection: "row", flexWrap: "wrap", gap: 12 }, card: { backgroundColor: "#111827", borderRadius: 8, overflow: "hidden", borderWidth: 1, borderColor: "rgba(148,163,184,0.14)", paddingBottom: 11 }, imageShell: { width: "100%", aspectRatio: 1, alignItems: "center", justifyContent: "center", backgroundColor: "#172033" }, image: { width: "100%", height: "100%", resizeMode: "cover" }, shop: { color: "#A78BFA", fontSize: 10, fontWeight: "800", marginHorizontal: 10, marginTop: 9 }, productName: { color: "#F8FAFC", fontSize: 13, fontWeight: "800", lineHeight: 18, minHeight: 36, marginHorizontal: 10, marginTop: 3 }, cardFooter: { marginHorizontal: 10, marginTop: 7, flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 5 }, price: { color: "#FFFFFF", fontWeight: "900", fontSize: 13, flex: 1 }, rating: { flexDirection: "row", gap: 3, alignItems: "center" }, ratingText: { color: "#CBD5E1", fontSize: 10, fontWeight: "700" },
  state: { minHeight: 260, alignItems: "center", justifyContent: "center", gap: 12, paddingHorizontal: 30 }, stateText: { color: "#94A3B8", textAlign: "center", lineHeight: 20 }, emptyTitle: { color: "#F8FAFC", fontSize: 18, fontWeight: "900" }, retry: { backgroundColor: "#7E22CE", paddingHorizontal: 18, paddingVertical: 11, borderRadius: 7 }, retryText: { color: "#FFFFFF", fontWeight: "900" }, moreButton: { alignSelf: "center", flexDirection: "row", gap: 7, alignItems: "center", marginTop: 20, backgroundColor: "#7E22CE", paddingHorizontal: 20, height: 44, borderRadius: 7 }, moreText: { color: "#FFFFFF", fontWeight: "900" },
});
