import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import {
  ActivityIndicator,
  Alert,
  Image,
  type ImageStyle,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { SafeAreaView } from "react-native-safe-area-context";
import * as ImagePicker from "expo-image-picker";

import { apiGetJson, apiPostJson } from "../api/http";
import { apiUrls, resolvePublicMediaUrl } from "../config/api";
import { useAuth } from "../auth/AuthContext";

type MediaItem = { uri: string; type: "image" | "video"; name?: string; mimeType?: string };

type AiVariant = {
  label?: string;
  url?: string;
  format?: string;
  generated_at?: string;
  status?: "draft" | "published" | "unpublished" | "archived";
};

type ProductAiStudio = {
  enabled?: boolean;
  mode?: string;
  quality?: {
    score?: number;
    width?: number;
    height?: number;
    size?: number;
    brightness?: number;
    background_removed?: boolean;
    optimized?: boolean;
  };
  suggestions?: string[];
  variants?: Record<string, AiVariant>;
  marketing?: {
    headline?: string;
    caption?: string;
    hashtags?: string[];
    video_script?: string[];
  };
  jobs?: Record<string, string>;
  validation?: { decision?: "accepted" | "accepted_with_recommendations" | "rejected"; label?: string; badges?: string[] };
  quality_report?: {
    score?: number;
    decision?: string;
    decision_label?: string;
    reasons?: string[];
    recommendations?: string[];
    badges?: string[];
    fingerprint?: string;
    checks?: Record<string, { score?: number; label?: string }>;
    policy?: { text_detection?: string; prohibited_content?: string; multiple_products?: string; manual_review_required?: boolean };
  };
  seo?: { filename?: string; alt?: string; short_description?: string; keywords?: string[] };
  actions?: string[];
};

type UploadMediaResult = {
  url: string;
  original_url?: string;
  kind?: "image" | "video";
  mime?: string;
  size?: number;
  ai?: ProductAiStudio | null;
  error?: string;
  message?: string;
  detail?: string;
};

// ---------------------------------------------------------------------
// Upload média multipart (renvoie l'URL publique, ou null si échec)
// ---------------------------------------------------------------------
async function uploadOneMedia(
  item: MediaItem,
  opts: { sessionId?: string | null; boutiqueId?: number; kind?: "image" | "video"; productName?: string; price?: string; studioMode?: "auto" | "full" }
): Promise<UploadMediaResult | null> {
  // Si déjà une URL HTTP, on la garde telle quelle.
  if (/^https?:\/\//i.test(item.uri)) return { url: item.uri, kind: item.type };

  const candidates = apiUrls("/nouru_/app/api_php/upload_media.php");
  const guessedExt = (item.name || item.uri).split("?")[0].split(".").pop()?.toLowerCase() || (item.type === "video" ? "mp4" : "jpg");
  const mime =
    item.mimeType ||
    (item.type === "video"
      ? guessedExt === "mov" ? "video/quicktime" : "video/mp4"
      : guessedExt === "png" ? "image/png" : guessedExt === "webp" ? "image/webp" : "image/jpeg");
  let lastError = "";

  for (const url of candidates) {
    try {
      const fd = new FormData();
      fd.append("kind", opts.kind || item.type);
      fd.append("studio_mode", opts.studioMode || "auto");
      if (opts.productName) fd.append("product_name", opts.productName);
      if (opts.price) fd.append("price", opts.price);
      if (opts.boutiqueId && opts.boutiqueId > 0) fd.append("boutique_id", String(opts.boutiqueId));
      const fileName = item.name || `${opts.kind || item.type}_${Date.now()}.${guessedExt}`;
      if (Platform.OS === "web") {
        const blob = await fetch(item.uri).then((response) => response.blob());
        fd.append("file", blob, fileName);
      } else {
        fd.append("file", {
          uri: item.uri,
          name: fileName,
          type: mime,
        } as any);
      }

      const res = await fetch(url, {
        method: "POST",
        headers: {
          ...(opts.sessionId ? { "X-Session-Id": opts.sessionId } : null),
          // NE PAS forcer Content-Type, fetch ajoute le boundary lui-même.
        },
        body: fd as any,
      });
      const text = await res.text();
      if (!res.ok) {
        if (res.status === 404 && /<html|<!doctype/i.test(text)) continue;
        lastError = `HTTP ${res.status}`;
        try {
          const json = JSON.parse(text);
          lastError = json?.message || json?.detail || json?.error || lastError;
        } catch {}
        continue;
      }
      const json = JSON.parse(text);
      if (json?.success && typeof json.url === "string") return json as UploadMediaResult;
      lastError = json?.message || json?.detail || json?.error || "Le serveur n'a pas confirme l'upload.";
      continue;
    } catch (error: any) {
      lastError = error?.message || "Connexion au serveur impossible.";
      continue;
    }
  }
  throw new Error(lastError || "Impossible d'uploader le media. Verifiez le reseau et la taille du fichier.");
}

// Upload séquentiel d'une liste de médias.
async function uploadAll(
  items: MediaItem[],
  opts: { sessionId?: string | null; boutiqueId?: number; kind?: "image" | "video"; productName?: string; price?: string; studioMode?: "auto" | "full" }
): Promise<UploadMediaResult[]> {
  const out: UploadMediaResult[] = [];
  for (const it of items) {
    try {
      const media = await uploadOneMedia(it, opts);
      if (media?.url) out.push(media);
    } catch (error) {
      console.warn("upload gallery failed", error);
    }
  }
  return out;
}

// ---------------------------------------------------------------------
// Types serveur
// ---------------------------------------------------------------------
type CategoryNode = {
  id: number;
  nom: string;
  slug: string;
  is_leaf: boolean;
  has_children: boolean;
  niveau?: number;
};

type CategoriesResponse =
  | { success: true; rows: CategoryNode[]; parent?: CategoryNode; type_boutique_id?: number }
  | { success: false; error: string };

type PublishResponse =
  | { success: true; product_id: number; category_id: number; category_nom: string }
  | { success: false; error: string; message?: string };

type ProductCurrency = "CDF" | "USD" | "EUR";

const PRODUCT_CURRENCIES: Array<{ code: ProductCurrency; label: string }> = [
  { code: "CDF", label: "Franc congolais" },
  { code: "USD", label: "Dollar US" },
  { code: "EUR", label: "Euro" },
];

type Props = {
  boutiqueId: number;
  typeBoutiqueId: number;
  editProductId?: number;
  onClose?: () => void;
  onPublished?: (productId: number) => void;
};

// ---------------------------------------------------------------------
// Composant principal
// ---------------------------------------------------------------------
export default function PublishProductScreen({ boutiqueId, typeBoutiqueId, editProductId, onClose, onPublished }: Props) {
  const { sessionId } = useAuth();

  // -------- Cascade catégories --------
  const [crumbs, setCrumbs] = useState<CategoryNode[]>([]); // chemin [racine, ..., parent courant]
  const [currentList, setCurrentList] = useState<CategoryNode[]>([]);
  const [chosenLeaf, setChosenLeaf] = useState<CategoryNode | null>(null);
  const [loadingCats, setLoadingCats] = useState(false);
  const [catModalOpen, setCatModalOpen] = useState(false);

  // -------- Champs produit --------
  const [name, setName] = useState("");
  const [description, setDescription] = useState("");
  const [features, setFeatures] = useState(""); // caractéristiques (libre, multi-lignes)
  const [returnPolicy, setReturnPolicy] = useState("Retour gratuit sous 14 jours.");
  const [priceOld, setPriceOld] = useState("");
  const [priceNow, setPriceNow] = useState("");
  const [productCurrency, setProductCurrency] = useState<ProductCurrency>("CDF");
  const [stockQty, setStockQty] = useState("1");
  const [sku, setSku] = useState("");
  const [sizesText, setSizesText] = useState(""); // "S, M, L, XL"
  const [colorsText, setColorsText] = useState(""); // "Noir, Blanc, Rouge"
  const [mainImage, setMainImage] = useState<MediaItem | null>(null);
  const [thumb, setThumb] = useState<MediaItem | null>(null);
  const [gallery, setGallery] = useState<MediaItem[]>([]);
  const [video, setVideo] = useState<MediaItem | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [studioLoading, setStudioLoading] = useState(false);
  const [aiStudio, setAiStudio] = useState<ProductAiStudio | null>(null);
  const [selectedAiVariantKey, setSelectedAiVariantKey] = useState<string | null>(null);
  const [publishedAiVariantKey, setPublishedAiVariantKey] = useState<string | null>(null);
  const [aiGeneratedAt, setAiGeneratedAt] = useState<string | null>(null);

  // -------- Promo / offre spéciale --------
  const [offerActive, setOfferActive] = useState(false);
  const [offerPct, setOfferPct] = useState("");
  const [offerStart, setOfferStart] = useState(""); // 'YYYY-MM-DD HH:MM:SS'
  const [offerEnd, setOfferEnd] = useState("");
  const [wholesaleActive, setWholesaleActive] = useState(false);
  const [wholesaleMinQty, setWholesaleMinQty] = useState("");
  const [wholesalePrice, setWholesalePrice] = useState("");
  const [wholesaleDiscount, setWholesaleDiscount] = useState("");
  const [affiliateActive, setAffiliateActive] = useState(false);
  const [affiliateCommissionType, setAffiliateCommissionType] = useState<"percent" | "fixed">("percent");
  const [affiliateCommission, setAffiliateCommission] = useState("5");
  const [ambassadorCommission, setAmbassadorCommission] = useState("10");
  const [affiliateCoupons, setAffiliateCoupons] = useState(true);
  const [ambassadorCoupons, setAmbassadorCoupons] = useState(true);
  const isEditing = Number.isFinite(editProductId) && (editProductId ?? 0) > 0;

  useEffect(() => {
    if (!offerActive || offerStart || offerEnd) return;
    const start = new Date();
    const end = new Date(start.getTime() + 7 * 24 * 60 * 60 * 1000);
    setOfferStart(formatSqlDateTime(start));
    setOfferEnd(formatSqlDateTime(end));
  }, [offerActive, offerEnd, offerStart]);

  // -------- SKU auto-généré --------
  const generatedSku = useMemo(() => {
    const slugBase = (name || "PRD").toUpperCase().replace(/[^A-Z0-9]+/g, "").slice(0, 6) || "PRD";
    const catTag = chosenLeaf ? String(chosenLeaf.id).padStart(4, "0") : "0000";
    const rand = Math.floor(1000 + Math.random() * 9000);
    return `${slugBase}-${catTag}-${rand}`;
  }, [name, chosenLeaf]);

  const aiVariantEntries = useMemo(() => {
    return Object.entries(aiStudio?.variants || {})
      .filter(([, variant]) => !!variant?.url)
      .map(([key, variant]) => [key, { ...variant, url: resolvePublicMediaUrl(variant.url) }] as const);
  }, [aiStudio]);

  useEffect(() => {
    if (!aiVariantEntries.length) {
      setSelectedAiVariantKey(null);
      return;
    }
    setSelectedAiVariantKey((current) => current && aiVariantEntries.some(([key]) => key === current) ? current : aiVariantEntries[0][0]);
  }, [aiVariantEntries]);

  const publishAiVariant = useCallback(() => {
    const entry = aiVariantEntries.find(([key]) => key === selectedAiVariantKey);
    if (!entry?.[1]?.url) return;
    const [key, variant] = entry;
    Alert.alert(
      "Publier cette version ?",
      `La version « ${variant.label || key} » remplacera la version actuellement publiée.`,
      [
        { text: "Annuler", style: "cancel" },
        {
          text: "Publier",
          onPress: () => {
            setPublishedAiVariantKey(key);
            setMainImage({ uri: variant.url!, type: "image", name: `${key}.jpg`, mimeType: variant.format === "png" ? "image/png" : "image/jpeg" });
            Alert.alert("Version publiée", "Cette image est maintenant la version principale du produit.");
          },
        },
      ]
    );
  }, [aiVariantEntries, selectedAiVariantKey]);

  const previewAiVariant = useCallback((key: string, variant: AiVariant) => {
    if (!variant.url) return;
    setSelectedAiVariantKey(key);
    setMainImage({
      uri: resolvePublicMediaUrl(variant.url),
      type: "image",
      name: `${key}.${String(variant.format || "").toLowerCase().includes("png") ? "png" : "jpg"}`,
      mimeType: String(variant.format || "").toLowerCase().includes("png") ? "image/png" : "image/jpeg",
    });
  }, []);

  const productQuality = useMemo(() => {
    let score = Number(aiStudio?.quality?.score || 0);
    if (!score) score = mainImage ? 48 : 18;
    if (name.trim().length >= 8) score += 8;
    if (description.trim().length >= 80) score += 10;
    if (features.trim().length >= 20) score += 6;
    if (chosenLeaf) score += 8;
    if (priceNow && Number(priceNow.replace(",", ".")) > 0) score += 6;
    if (gallery.length >= 2) score += 6;
    if (video) score += 4;
    return Math.max(0, Math.min(100, Math.round(score)));
  }, [aiStudio, chosenLeaf, description, features, gallery.length, mainImage, name, priceNow, video]);

  const qualityHints = useMemo(() => {
    const hints = [...(aiStudio?.suggestions || [])];
    if (gallery.length < 2) hints.push("Ajoutez 2 photos supplementaires pour augmenter la confiance acheteur.");
    if (description.trim().length < 80) hints.push("Ajoutez une description plus complete pour mieux vendre.");
    if (!features.trim()) hints.push("Ajoutez les caracteristiques importantes: matiere, taille, garantie, origine.");
    if (!video) hints.push("Une courte video produit peut fortement augmenter la conversion.");
    return Array.from(new Set(hints)).slice(0, 5);
  }, [aiStudio, description, features, gallery.length, video]);

  const qualityDecision = aiStudio?.validation?.decision || aiStudio?.quality_report?.decision;
  const qualityChecks = useMemo(() => Object.entries(aiStudio?.quality_report?.checks || {}), [aiStudio]);

  useEffect(() => {
    // Si l'utilisateur n'a pas saisi de SKU manuellement, on le synchronise.
    if (!sku) setSku(generatedSku);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [generatedSku]);

  // -------- Prefill (mode édition) --------
  useEffect(() => {
    if (!isEditing) return;
    let alive = true;
    (async () => {
      const res = await apiGetJson<any>(
        `/nouru_/app/api_php/ajax_product_detail.php?product_id=${editProductId}`,
        { sessionId, timeoutMs: 8000 }
      );
      if (!alive) return;
      if (!res.ok || !res.data?.success) return;
      const p = res.data.product || {};
      setName(String(p.name ?? ""));
      setDescription(String(p.description ?? ""));
      setSku(String(p.sku ?? ""));
      if (typeof p.price === "number" && p.price > 0) setPriceNow(String(p.price).replace(".", ","));
      if (typeof p.old_price === "number" && p.old_price > 0) setPriceOld(String(p.old_price).replace(".", ","));
      const savedCurrency = String(p.currency || "").toUpperCase();
      if (["CDF", "USD", "EUR"].includes(savedCurrency)) setProductCurrency(savedCurrency as ProductCurrency);
      if (typeof p.qty === "number") setStockQty(String(p.qty));
      // Images (URLs)
      const feat = String(p.featured_photo_url ?? "");
      if (feat) setMainImage({ uri: feat, type: "image", name: "main.jpg" });
      const photos: string[] = Array.isArray(res.data.photos) ? res.data.photos : [];
      if (photos.length > 0) setGallery(photos.map((u) => ({ uri: u, type: "image", name: "img.jpg" })));
      const vid = String(p.video_url ?? p.video ?? "");
      if (vid) setVideo({ uri: vid, type: "video", name: "video.mp4" });
    })();
    return () => { alive = false; };
  }, [isEditing, editProductId, sessionId]);

  // -------- Chargement des racines au mount --------
  useEffect(() => {
    let alive = true;
    (async () => {
      setLoadingCats(true);
      const res = await apiGetJson<CategoriesResponse>(
        `/nouru_/app/api_php/ajax_categories_root.php?type_boutique_id=${typeBoutiqueId}&boutique_id=${boutiqueId}`,
        { sessionId, timeoutMs: 6000 }
      );
      if (!alive) return;
      setLoadingCats(false);
      if (res.ok && res.data.success) {
        setCurrentList(res.data.rows);
        setCrumbs([]);
      } else {
        Alert.alert("Catégories", res.ok ? (res.data as any).error : res.error);
      }
    })();
    return () => {
      alive = false;
    };
  }, [boutiqueId, typeBoutiqueId, sessionId]);

  const openChildren = useCallback(
    async (parent: CategoryNode) => {
      // Si feuille → on sélectionne et on ferme la modale.
      if (parent.is_leaf) {
        setChosenLeaf(parent);
        setCatModalOpen(false);
        return;
      }
      setLoadingCats(true);
      const res = await apiGetJson<CategoriesResponse>(
        `/nouru_/app/api_php/ajax_categories_children.php?parent_id=${parent.id}&type_boutique_id=${typeBoutiqueId}`,
        { sessionId, timeoutMs: 6000 }
      );
      setLoadingCats(false);
      if (res.ok && res.data.success) {
        setCrumbs((prev) => [...prev, parent]);
        setCurrentList(res.data.rows);
      } else {
        Alert.alert("Catégories", res.ok ? (res.data as any).error : res.error);
      }
    },
    [sessionId, typeBoutiqueId]
  );

  const goBackCrumb = useCallback(
    async (toIndex: number) => {
      // toIndex = -1 → retour racines ; sinon on remonte au parent à cet index.
      if (toIndex < 0) {
        setLoadingCats(true);
        const res = await apiGetJson<CategoriesResponse>(
          `/nouru_/app/api_php/ajax_categories_root.php?type_boutique_id=${typeBoutiqueId}&boutique_id=${boutiqueId}`,
          { sessionId, timeoutMs: 6000 }
        );
        setLoadingCats(false);
        if (res.ok && res.data.success) {
          setCrumbs([]);
          setCurrentList(res.data.rows);
        }
        return;
      }
      const parent = crumbs[toIndex];
      if (!parent) return;
      setLoadingCats(true);
      const res = await apiGetJson<CategoriesResponse>(
        `/nouru_/app/api_php/ajax_categories_children.php?parent_id=${parent.id}&type_boutique_id=${typeBoutiqueId}`,
        { sessionId, timeoutMs: 6000 }
      );
      setLoadingCats(false);
      if (res.ok && res.data.success) {
        setCrumbs((prev) => prev.slice(0, toIndex + 1));
        setCurrentList(res.data.rows);
      }
    },
    [boutiqueId, crumbs, sessionId, typeBoutiqueId]
  );

  // -------- Sélecteurs média --------
  const pickImage = useCallback(
    async (kind: "main" | "thumb" | "gallery") => {
      const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!perm.granted) {
        Alert.alert("Permission requise", "Autorisez l'accès aux photos pour continuer.");
        return;
      }
      const res = await ImagePicker.launchImageLibraryAsync({
        mediaTypes: "images",
        allowsMultipleSelection: kind === "gallery",
        quality: 0.85,
      });
      if (res.canceled) return;
      const items: MediaItem[] = res.assets.map((a) => ({
        uri: a.uri,
        type: "image",
        name: a.fileName || `photo_${Date.now()}.jpg`,
        mimeType: a.mimeType || "image/jpeg",
      }));
      if (kind === "main") setMainImage(items[0]);
      else if (kind === "thumb") setThumb(items[0]);
      else setGallery((prev) => [...prev, ...items].slice(0, 10));
    },
    []
  );

  const pickVideo = useCallback(async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      Alert.alert("Permission requise", "Autorisez l'accès aux vidéos pour continuer.");
      return;
    }
    const res = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: "videos",
      quality: 0.8,
      videoMaxDuration: 60,
    });
    if (res.canceled) return;
    const a = res.assets[0];
    setVideo({ uri: a.uri, type: "video", name: a.fileName || `video_${Date.now()}.mp4`, mimeType: a.mimeType || "video/mp4" });
  }, []);

  const runAiStudio = useCallback(async () => {
    if (!mainImage) {
      Alert.alert("Studio IA NOURU", "Ajoutez d'abord une photo principale.");
      return;
    }
    setStudioLoading(true);
    try {
      const media = await uploadOneMedia(mainImage, {
        sessionId,
        boutiqueId,
        kind: "image",
        productName: name || "Produit NOURU",
        price: priceNow,
        studioMode: "full",
      });
      if (!media?.url) {
        Alert.alert("Studio IA NOURU", "Impossible d'ameliorer cette photo pour le moment.");
        return;
      }
      setMainImage({ uri: resolvePublicMediaUrl(media.url), type: "image", name: "nouru-ai-catalogue.jpg", mimeType: "image/jpeg" });
      if (media.ai) {
      setAiStudio(media.ai);
      setAiGeneratedAt(new Date().toISOString());
        if (!description.trim() && media.ai.marketing?.caption) {
          setDescription(media.ai.marketing.caption);
        }
      }
      const hasVariants = Object.values(media.ai?.variants || {}).some((variant) => !!variant?.url);
      Alert.alert(
        "Studio IA NOURU",
        hasVariants
          ? "Photo optimisee et variantes generees."
          : "Photo enregistree. Le Studio IA local n'a pas genere de variante, mais vous pouvez publier le produit."
      );
    } catch (error: any) {
      Alert.alert("Studio IA NOURU", error?.message || "Impossible d'ameliorer cette photo pour le moment.");
    } finally {
      setStudioLoading(false);
    }
  }, [boutiqueId, description, mainImage, name, priceNow, sessionId]);

  const removeGallery = useCallback((index: number) => {
    setGallery((prev) => prev.filter((_, i) => i !== index));
  }, []);

  // -------- Validation + Submit --------
  const validate = useCallback((): string | null => {
    if (!name.trim()) return "Le nom du produit est requis.";
    if (!chosenLeaf) return "Choisissez une catégorie finale.";
    const pn = parseFloat(priceNow.replace(",", "."));
    if (!pn || pn <= 0) return "Le prix actuel doit être supérieur à 0.";
    if (priceOld) {
      const po = parseFloat(priceOld.replace(",", "."));
      if (po && po < pn) return "Le prix barré doit être supérieur au prix actuel.";
    }
    if (!mainImage) return "Ajoutez au moins la photo principale.";
    return null;
  }, [chosenLeaf, mainImage, name, priceNow, priceOld]);

  const handleSubmit = useCallback(async () => {
    const err = validate();
    if (err) {
      Alert.alert("Champs manquants", err);
      return;
    }
    setSubmitting(true);

    // 1) Uploader tous les médias locaux vers le serveur (multipart).
    let mainUrl = "", thumbUrl = "", videoUrl = "";
    let galleryUrls: string[] = [];
    let submittedAiStudio = aiStudio;
    let mainFingerprint = aiStudio?.quality_report?.fingerprint || "";
    try {
      if (mainImage) {
        const u = await uploadOneMedia(mainImage, { sessionId, boutiqueId, kind: "image", productName: name, price: priceNow, studioMode: "auto" });
        if (!u?.url) {
          setSubmitting(false);
          Alert.alert("Upload échoué", "Impossible d'uploader la photo principale.");
          return;
        }
        mainUrl = u.url;
        if (u.ai) {
          submittedAiStudio = u.ai;
          mainFingerprint = u.ai.quality_report?.fingerprint || mainFingerprint;
          setAiStudio(u.ai);
          const decision = u.ai.validation?.decision || u.ai.quality_report?.decision;
          if (decision === "rejected") {
            setSubmitting(false);
            Alert.alert(
              "Photo principale refusée",
              (u.ai.quality_report?.reasons || ["Cette image ne respecte pas le niveau de qualité minimum NOURU."]).join("\n")
            );
            return;
          }
        }
      }
      if (thumb) {
        const u = await uploadOneMedia(thumb, { sessionId, boutiqueId, kind: "image", productName: name, price: priceNow, studioMode: "auto" });
        if (u?.url) thumbUrl = u.url;
      }
      if (video) {
        const u = await uploadOneMedia(video, { sessionId, boutiqueId, kind: "video" });
        if (u?.url) videoUrl = u.url;
      }
      if (gallery.length > 0) {
        const galleryMedia = await uploadAll(gallery, { sessionId, boutiqueId, kind: "image", productName: name, price: priceNow, studioMode: "auto" });
        galleryUrls = galleryMedia.map((media) => media.url);
        const fingerprints = new Map<string, number>();
        if (mainFingerprint) fingerprints.set(mainFingerprint, 0);
        for (let index = 0; index < galleryMedia.length; index += 1) {
          const fingerprint = galleryMedia[index].ai?.quality_report?.fingerprint || "";
          if (!fingerprint) continue;
          const previous = fingerprints.get(fingerprint);
          if (previous !== undefined) {
            setSubmitting(false);
            Alert.alert("Image en double", `L'image n°${index + 2} est un doublon de l'image n°${previous + 1}. Retirez-la avant de publier.`);
            return;
          }
          fingerprints.set(fingerprint, index + 1);
        }
      }
    } catch (e: any) {
      setSubmitting(false);
      Alert.alert("Upload échoué", e?.message || "Erreur réseau pendant l'upload.");
      return;
    }

    // 2) Publier le produit avec les URLs serveur.
    const payload: any = {
      boutique_id: boutiqueId,
      category_id: chosenLeaf!.id,
      p_name: name.trim(),
      p_description: description.trim(),
      p_features: features.trim(),
      p_return_policy: returnPolicy.trim(),
      p_price: parseFloat(priceNow.replace(",", ".")),
      p_price_old: priceOld ? parseFloat(priceOld.replace(",", ".")) : null,
      product_currency: productCurrency,
      p_qty: parseInt(stockQty || "1", 10),
      p_sku: sku || generatedSku,
      p_sizes: sizesText.split(/[,;|]/).map((s) => s.trim()).filter(Boolean),
      p_colors: colorsText.split(/[,;|]/).map((s) => s.trim()).filter(Boolean),
      image_url: mainUrl,
      thumb_url: thumbUrl,
      video_url: videoUrl,
      gallery: galleryUrls,
      ai_studio: submittedAiStudio,
      quality_score: Number(submittedAiStudio?.quality_report?.score || submittedAiStudio?.quality?.score || productQuality),
      offre_speciale: offerActive ? 1 : 0,
      pourcentage_promo: offerPct ? parseInt(offerPct, 10) : 0,
      start_date: offerStart || null,
      end_date: offerEnd || null,
      wholesale_active: wholesaleActive ? 1 : 0,
      wholesale_min_qty: wholesaleMinQty ? parseInt(wholesaleMinQty, 10) : 0,
      wholesale_price: wholesalePrice ? parseFloat(wholesalePrice.replace(",", ".")) : 0,
      wholesale_discount: wholesaleDiscount ? parseInt(wholesaleDiscount, 10) : 0,
      affiliate_active: affiliateActive ? 1 : 0,
      affiliate_commission_type: affiliateCommissionType,
      affiliate_commission: Number(affiliateCommission.replace(",", ".")) || 0,
      ambassador_commission: Number(ambassadorCommission.replace(",", ".")) || 0,
      allow_affiliate_coupons: affiliateCoupons ? 1 : 0,
      allow_ambassador_coupons: ambassadorCoupons ? 1 : 0,
    };
    if (isEditing) payload.product_id = editProductId;

    const res = await apiPostJson<PublishResponse>("/nouru_/app/api_php/publish_product.php", payload, {
      sessionId,
      timeoutMs: 15000,
    });
    setSubmitting(false);

    if (res.ok && res.data.success) {
      Alert.alert(isEditing ? "Produit mis à jour ✅" : "Produit publié 🎉", `ID #${res.data.product_id} — Catégorie : ${res.data.category_nom}`);
      onPublished?.(res.data.product_id);
    } else {
      const msg = res.ok
        ? (res.data as any).message || (res.data as any).error || "Échec publication"
        : res.error;
      Alert.alert("Erreur publication", msg);
    }
  }, [
    boutiqueId,
      aiStudio,
    chosenLeaf,
    colorsText,
    description,
    features,
    gallery,
    generatedSku,
    mainImage,
    name,
    onPublished,
    priceNow,
    priceOld,
    productCurrency,
    productQuality,
    returnPolicy,
    sessionId,
    sizesText,
    sku,
    stockQty,
    thumb,
    validate,
    video,
    isEditing,
    editProductId,
    offerActive,
    offerPct,
    offerStart,
    offerEnd,
    wholesaleActive,
    wholesaleMinQty,
    wholesalePrice,
    wholesaleDiscount,
    affiliateActive,
    affiliateCommissionType,
    affiliateCommission,
    ambassadorCommission,
    affiliateCoupons,
    ambassadorCoupons,
  ]);

  // -------- Chemin de catégorie affiché --------
  const categoryDisplay = useMemo(() => {
    if (!chosenLeaf) return "Choisir la catégorie...";
    const path = [...crumbs.map((c) => c.nom), chosenLeaf.nom];
    return path.join(" › ");
  }, [chosenLeaf, crumbs]);

  // -------- Render --------
  return (
    <SafeAreaView edges={["top", "left", "right"]} style={styles.safe}>
      {/* HEADER */}
      <LinearGradient colors={["#0F172A", "#1E1B4B", "#312E81"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.header}>
        <Pressable accessibilityRole="button" onPress={onClose} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={20} color="#F8FAFC" />
        </Pressable>
        <View style={{ flex: 1 }}>
          <Text style={styles.headerEyebrow}>NOUVEAU PRODUIT</Text>
          <Text style={styles.headerTitle}>{isEditing ? "Modifier l'article" : "Publier un article"}</Text>
        </View>
        <Pressable accessibilityRole="button" onPress={handleSubmit} style={[styles.publishBtn, submitting && { opacity: 0.6 }]} disabled={submitting}>
          {submitting ? (
            <ActivityIndicator size="small" color="#0F172A" />
          ) : (
            <>
              <Ionicons name="cloud-upload" size={14} color="#0F172A" />
              <Text style={styles.publishBtnText}>{isEditing ? "Enregistrer" : "Publier"}</Text>
            </>
          )}
        </Pressable>
      </LinearGradient>

      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === "ios" ? "padding" : "height"}>
        <ScrollView
          style={{ flex: 1 }}
          contentContainerStyle={styles.scroll}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          {/* SECTION : Identité */}
          <SectionCard icon="pricetag" title="Identité produit" subtitle="Nom, SKU, catégorie">
            <Field label="Nom du produit *">
              <TextInput
                placeholder="Ex. T-shirt en coton bio col rond"
                placeholderTextColor="#64748B"
                style={styles.input}
                value={name}
                onChangeText={setName}
                maxLength=  {120}
              />
            </Field>

            <Field label="SKU (généré, modifiable)">
              <View style={styles.skuRow}>
                <TextInput
                  placeholder="SKU"
                  placeholderTextColor="#64748B"
                  style={[styles.input, { flex: 1 }]}
                  value={sku}
                  onChangeText={setSku}
                  autoCapitalize="characters"
                />
                <Pressable accessibilityRole="button" onPress={() => setSku(generatedSku)} style={styles.skuBtn}>
                  <Ionicons name="refresh" size={14} color="#A855F7" />
                </Pressable>
              </View>
            </Field>

            <Field label="Catégorie *">
              <Pressable accessibilityRole="button" onPress={() => setCatModalOpen(true)} style={styles.catSelector}>
                <Ionicons name="git-branch" size={16} color="#A855F7" />
                <Text style={[styles.catSelectorText, !chosenLeaf && { color: "#64748B" }]} numberOfLines={2}>
                  {categoryDisplay}
                </Text>
                <Ionicons name="chevron-forward" size={16} color="#64748B" />
              </Pressable>
            </Field>
          </SectionCard>

          {/* SECTION : Prix & Stock */}
          <SectionCard icon="cash" title="Prix & Stock" subtitle="Promotion et inventaire">
            <Field label="Devise de publication (facultatif)">
              <View style={styles.row2}>
                {PRODUCT_CURRENCIES.map((currency) => {
                  const selected = productCurrency === currency.code;
                  return (
                    <Pressable
                      key={currency.code}
                      accessibilityRole="button"
                      accessibilityState={{ selected }}
                      onPress={() => setProductCurrency(currency.code)}
                      style={[styles.toggleRow, { flex: 1 }, selected && styles.toggleRowActive]}
                    >
                      <Ionicons name={selected ? "radio-button-on" : "radio-button-off"} size={16} color={selected ? "#A855F7" : "#94A3B8"} />
                      <View style={{ flex: 1 }}>
                        <Text style={styles.toggleLabel}>{currency.code}</Text>
                        <Text style={{ color: "#64748B", fontSize: 9 }}>{currency.label}</Text>
                      </View>
                    </Pressable>
                  );
                })}
              </View>
            </Field>
            <View style={styles.row2}>
              <Field label={`Prix barré (avant) - ${productCurrency}`} flex>
                <TextInput
                  placeholder="29.99"
                  placeholderTextColor="#64748B"
                  style={styles.input}
                  value={priceOld}
                  onChangeText={setPriceOld}
                  keyboardType="decimal-pad"
                />
              </Field>
              <Field label={`Prix actuel * - ${productCurrency}`} flex>
                <TextInput
                  placeholder="19.99"
                  placeholderTextColor="#64748B"
                  style={styles.input}
                  value={priceNow}
                  onChangeText={setPriceNow}
                  keyboardType="decimal-pad"
                />
              </Field>
            </View>
            {priceOld && priceNow && parseFloat(priceOld) > parseFloat(priceNow) ? (
              <View style={styles.discountBadge}>
                <Ionicons name="flame" size={12} color="#FACC15" />
                <Text style={styles.discountText}>
                  -{Math.round(((parseFloat(priceOld) - parseFloat(priceNow)) / parseFloat(priceOld)) * 100)}%
                </Text>
              </View>
            ) : null}

            <Field label="Stock disponible">
              <TextInput
                placeholder="1"
                placeholderTextColor="#64748B"
                style={styles.input}
                value={stockQty}
                onChangeText={setStockQty}
                keyboardType="number-pad"
              />
            </Field>
          </SectionCard>

          {/* SECTION : Offre spéciale / promotion */}
          <SectionCard icon="pricetag" title="Offre spéciale" subtitle="Promotion limitée dans le temps">
            <Pressable
              accessibilityRole="button"
              onPress={() => setOfferActive((v) => !v)}
              style={[styles.toggleRow, offerActive && styles.toggleRowActive]}
            >
              <Ionicons name={offerActive ? "checkmark-circle" : "ellipse-outline"} size={18} color={offerActive ? "#22C55E" : "#94A3B8"} />
              <Text style={styles.toggleLabel}>Activer l'offre spéciale</Text>
            </Pressable>
            {offerActive ? (
              <>
                <Field label="Réduction % (optionnel, sinon déduit du prix barré)">
                  <TextInput
                    placeholder="20"
                    placeholderTextColor="#64748B"
                    style={styles.input}
                    value={offerPct}
                    onChangeText={setOfferPct}
                    keyboardType="number-pad"
                  />
                </Field>
                <DateTimeFields label="Debut de l'offre" value={offerStart} onChange={setOfferStart} />
                <DateTimeFields label="Fin de l'offre" value={offerEnd} onChange={setOfferEnd} />
              </>
            ) : null}
          </SectionCard>

          {/* SECTION : Offre en gros */}
          <SectionCard icon="cube" title="Produits en gros" subtitle="Prix reserve aux achats en quantite">
            <Pressable
              accessibilityRole="button"
              onPress={() => setWholesaleActive((v) => !v)}
              style={[styles.toggleRow, wholesaleActive && styles.toggleRowActive]}
            >
              <Ionicons name={wholesaleActive ? "checkmark-circle" : "ellipse-outline"} size={18} color={wholesaleActive ? "#22C55E" : "#94A3B8"} />
              <Text style={styles.toggleLabel}>Activer l'offre en gros pour ce produit</Text>
            </Pressable>
            {wholesaleActive ? (
              <>
                <View style={{ flexDirection: "row", gap: 8 }}>
                  <Field label="Quantite minimum" flex>
                    <TextInput
                      placeholder="10"
                      placeholderTextColor="#64748B"
                      style={styles.input}
                      value={wholesaleMinQty}
                      onChangeText={setWholesaleMinQty}
                      keyboardType="number-pad"
                    />
                  </Field>
                  <Field label={`Prix en gros (${productCurrency})`} flex>
                    <TextInput
                      placeholder="Prix reserve"
                      placeholderTextColor="#64748B"
                      style={styles.input}
                      value={wholesalePrice}
                      onChangeText={setWholesalePrice}
                      keyboardType="decimal-pad"
                    />
                  </Field>
                </View>
                <Field label="Reduction gros % (optionnel)">
                  <TextInput
                    placeholder="15"
                    placeholderTextColor="#64748B"
                    style={styles.input}
                    value={wholesaleDiscount}
                    onChangeText={setWholesaleDiscount}
                    keyboardType="number-pad"
                  />
                </Field>
              </>
            ) : null}
          </SectionCard>

          <SectionCard icon="cash" title="Programme d'affiliation" subtitle="Choisissez qui peut promouvoir ce produit">
            <Pressable
              accessibilityRole="button"
              onPress={() => setAffiliateActive((value) => !value)}
              style={[styles.toggleRow, affiliateActive && styles.toggleRowActive]}
            >
              <Ionicons name={affiliateActive ? "checkmark-circle" : "ellipse-outline"} size={18} color={affiliateActive ? "#22C55E" : "#94A3B8"} />
              <Text style={styles.toggleLabel}>Autoriser Partager & Gagner pour ce produit</Text>
            </Pressable>
            {affiliateActive ? (
              <>
                <View style={{ flexDirection: "row", gap: 8 }}>
                  <Pressable onPress={() => setAffiliateCommissionType("percent")} style={[styles.toggleRow, { flex: 1 }, affiliateCommissionType === "percent" && styles.toggleRowActive]}>
                    <Ionicons name={affiliateCommissionType === "percent" ? "radio-button-on" : "radio-button-off"} size={16} color="#A855F7" />
                    <Text style={styles.toggleLabel}>Pourcentage</Text>
                  </Pressable>
                  <Pressable onPress={() => setAffiliateCommissionType("fixed")} style={[styles.toggleRow, { flex: 1 }, affiliateCommissionType === "fixed" && styles.toggleRowActive]}>
                    <Ionicons name={affiliateCommissionType === "fixed" ? "radio-button-on" : "radio-button-off"} size={16} color="#A855F7" />
                    <Text style={styles.toggleLabel}>Montant fixe</Text>
                  </Pressable>
                </View>
                <View style={{ flexDirection: "row", gap: 8 }}>
                  <Field label={`Commission affilié (${affiliateCommissionType === "percent" ? "%" : productCurrency})`} flex>
                    <TextInput value={affiliateCommission} onChangeText={setAffiliateCommission} keyboardType="decimal-pad" placeholder="5" placeholderTextColor="#64748B" style={styles.input} />
                  </Field>
                  <Field label={`Commission ambassadeur (${affiliateCommissionType === "percent" ? "%" : productCurrency})`} flex>
                    <TextInput value={ambassadorCommission} onChangeText={setAmbassadorCommission} keyboardType="decimal-pad" placeholder="10" placeholderTextColor="#64748B" style={styles.input} />
                  </Field>
                </View>
                <Pressable onPress={() => setAffiliateCoupons((value) => !value)} style={[styles.toggleRow, affiliateCoupons && styles.toggleRowActive]}>
                  <Ionicons name={affiliateCoupons ? "checkmark-circle" : "ellipse-outline"} size={17} color={affiliateCoupons ? "#22C55E" : "#94A3B8"} />
                  <Text style={styles.toggleLabel}>Autoriser les coupons affiliés</Text>
                </Pressable>
                <Pressable onPress={() => setAmbassadorCoupons((value) => !value)} style={[styles.toggleRow, ambassadorCoupons && styles.toggleRowActive]}>
                  <Ionicons name={ambassadorCoupons ? "checkmark-circle" : "ellipse-outline"} size={17} color={ambassadorCoupons ? "#22C55E" : "#94A3B8"} />
                  <Text style={styles.toggleLabel}>Autoriser les coupons ambassadeurs</Text>
                </Pressable>
              </>
            ) : null}
          </SectionCard>

          {/* SECTION : Variantes */}
          <SectionCard icon="layers" title="Variantes" subtitle="Tailles & couleurs">
            <Field label="Tailles disponibles (séparées par virgules)">
              <TextInput
                placeholder="S, M, L, XL"
                placeholderTextColor="#64748B"
                style={styles.input}
                value={sizesText}
                onChangeText={setSizesText}
              />
            </Field>
            <ChipsPreview label="Tailles" items={sizesText} accent="#7C3AED" />

            <Field label="Couleurs">
              <TextInput
                placeholder="Noir, Blanc, Rouge"
                placeholderTextColor="#64748B"
                style={styles.input}
                value={colorsText}
                onChangeText={setColorsText}
              />
            </Field>
            <ChipsPreview label="Couleurs" items={colorsText} accent="#EC4899" />
          </SectionCard>

          {/* SECTION : Médias */}
          <SectionCard icon="images" title="Médias" subtitle="Photo principale, miniature, galerie, vidéo">
            <Text style={styles.mediaSub}>Photo principale (grande) *</Text>
            <MediaTile media={mainImage} onPress={() => pickImage("main")} onClear={() => setMainImage(null)} placeholder="Ajouter la photo HD" tall />

            <Text style={styles.mediaSub}>Miniature (carré)</Text>
            <MediaTile media={thumb} onPress={() => pickImage("thumb")} onClear={() => setThumb(null)} placeholder="Ajouter une miniature" />

            <Text style={styles.mediaSub}>Galerie ({gallery.length}/10)</Text>
            <View style={styles.galleryWrap}>
              {gallery.map((g, idx) => (
                <View key={`${g.uri}-${idx}`} style={styles.galleryItem}>
                  <Image source={{ uri: g.uri }} style={StyleSheet.absoluteFillObject} resizeMode="cover" />
                  <Pressable accessibilityRole="button" onPress={() => removeGallery(idx)} style={styles.galleryRemove}>
                    <Ionicons name="close" size={12} color="#F8FAFC" />
                  </Pressable>
                </View>
              ))}
              {gallery.length < 10 ? (
                <Pressable accessibilityRole="button" onPress={() => pickImage("gallery")} style={[styles.galleryItem, styles.galleryAdd]}>
                  <Ionicons name="add" size={26} color="#A855F7" />
                </Pressable>
              ) : null}
            </View>

            <Text style={styles.mediaSub}>Vidéo (max 60s)</Text>
            <Pressable accessibilityRole="button" onPress={pickVideo} style={styles.videoBtn}>
              <Ionicons name={video ? "checkmark-circle" : "videocam"} size={18} color={video ? "#22C55E" : "#A855F7"} />
              <Text style={styles.videoBtnText}>{video ? video.name || "Vidéo ajoutée" : "Ajouter une vidéo de présentation"}</Text>
              {video ? (
                <Pressable accessibilityRole="button" onPress={() => setVideo(null)} hitSlop={8}>
                  <Ionicons name="trash" size={16} color="#EF4444" />
                </Pressable>
              ) : null}
            </Pressable>
          </SectionCard>

          <SectionCard icon="sparkles" title="Studio IA NOURU" subtitle="Optimisation photo, assets marketing et score qualite">
            <View style={styles.qualityHero}>
              <View style={styles.scoreRing}>
                <Text style={styles.scoreNumber}>{productQuality}</Text>
                <Text style={styles.scoreLabel}>/100</Text>
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.aiTitle}>Score Qualite Produit NOURU</Text>
                <Text style={styles.aiText}>
                  {productQuality >= 90
                    ? "Fiche presque premium. Elle est prete pour le catalogue et les lives."
                    : productQuality >= 70
                      ? "Bonne base. Quelques optimisations peuvent encore augmenter la conversion."
                      : "Ajoutez plus de contenu et lancez le Studio IA pour un rendu plus professionnel."}
                </Text>
              </View>
            </View>

            {aiStudio?.quality_report ? (
              <View style={styles.qualityReportCard}>
                <View style={styles.qualityDecisionRow}>
                  <View style={[
                    styles.qualityDecisionIcon,
                    qualityDecision === "accepted" ? styles.qualityAccepted : qualityDecision === "rejected" ? styles.qualityRejected : styles.qualityWarning,
                  ]}>
                    <Ionicons name={qualityDecision === "accepted" ? "checkmark" : qualityDecision === "rejected" ? "close" : "alert"} size={18} color="#FFFFFF" />
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.qualityDecisionTitle}>{aiStudio.validation?.label || aiStudio.quality_report.decision_label || "Analyse terminée"}</Text>
                    <Text style={styles.qualityDecisionSubtitle}>Contrôle automatique de la photo principale</Text>
                  </View>
                  <Text style={styles.qualityDecisionScore}>{aiStudio.quality_report.score ?? productQuality}/100</Text>
                </View>

                {aiStudio.quality_report.badges?.length ? (
                  <View style={styles.qualityBadges}>
                    {aiStudio.quality_report.badges.map((badge) => (
                      <View key={badge} style={styles.qualityBadge}><Ionicons name="ribbon-outline" size={12} color="#FDE68A" /><Text style={styles.qualityBadgeText}>{badge}</Text></View>
                    ))}
                  </View>
                ) : null}

                <View style={styles.qualityChecksGrid}>
                  {qualityChecks.map(([key, check]) => (
                    <View key={key} style={styles.qualityCheckItem}>
                      <View style={styles.qualityCheckTop}><Text style={styles.qualityCheckName}>{({ sharpness: "Netteté", resolution: "Résolution", lighting: "Éclairage", contrast: "Contraste", noise: "Bruit", background: "Fond", visibility: "Visibilité", compression: "Compression", professionalism: "Professionnalisme" } as Record<string, string>)[key] || key}</Text><Text style={styles.qualityCheckScore}>{check.score ?? 0}</Text></View>
                      <View style={styles.qualityProgress}><View style={[styles.qualityProgressFill, { width: `${Math.max(2, Math.min(100, Number(check.score || 0)))}%` }]} /></View>
                      <Text style={styles.qualityCheckLabel} numberOfLines={1}>{check.label || "Analysé"}</Text>
                    </View>
                  ))}
                </View>

                {aiStudio.quality_report.reasons?.map((reason) => <View key={reason} style={styles.qualityMessage}><Ionicons name="close-circle" size={15} color="#F87171" /><Text style={styles.qualityReasonText}>{reason}</Text></View>)}
                {aiStudio.quality_report.recommendations?.map((recommendation) => <View key={recommendation} style={styles.qualityMessage}><Ionicons name="bulb-outline" size={15} color="#FBBF24" /><Text style={styles.qualityRecommendationText}>{recommendation}</Text></View>)}

                {aiStudio.quality_report.policy?.text_detection === "pending_model_review" ? (
                  <View style={styles.policyNotice}><Ionicons name="shield-checkmark-outline" size={15} color="#C4B5FD" /><Text style={styles.policyNoticeText}>Textes, produits multiples et contenu sensible : contrôle renforcé lors de la validation serveur.</Text></View>
                ) : null}

                {aiStudio.seo ? (
                  <View style={styles.seoBox}>
                    <Text style={styles.seoTitle}>Référencement automatique</Text>
                    <Text style={styles.seoText}>Nom : {aiStudio.seo.filename}</Text>
                    <Text style={styles.seoText}>ALT : {aiStudio.seo.alt}</Text>
                  </View>
                ) : null}
              </View>
            ) : null}

            <Pressable accessibilityRole="button" onPress={runAiStudio} disabled={studioLoading || !mainImage} style={[styles.aiButton, (!mainImage || studioLoading) && { opacity: 0.62 }]}>
              {studioLoading ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name="color-wand" size={16} color="#FFFFFF" />}
              <Text style={styles.aiButtonText}>{studioLoading ? "Studio IA en cours..." : "Ameliorer avec l'IA"}</Text>
            </Pressable>

            {qualityHints.length ? (
              <View style={styles.aiHintList}>
                {qualityHints.map((hint, index) => (
                  <View key={`${hint}-${index}`} style={styles.aiHintRow}>
                    <Ionicons name="checkmark-circle" size={14} color="#22C55E" />
                    <Text style={styles.aiHintText}>{hint}</Text>
                  </View>
                ))}
              </View>
            ) : null}

            {aiVariantEntries.length ? (
              <>
                <Text style={styles.mediaSub}>Versions generees</Text>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.aiVariantsRow}>
                  {aiVariantEntries.map(([key, variant]) => (
                    <Pressable
                      key={key}
                      accessibilityRole="button"
                      onPress={() => previewAiVariant(key, variant)}
                      style={[styles.aiVariantCard, selectedAiVariantKey === key && styles.aiVariantCardSelected]}
                    >
                      {variant.url ? <Image source={{ uri: variant.url }} style={styles.aiVariantImage as ImageStyle} resizeMode="contain" /> : null}
                      <Text style={styles.aiVariantTitle} numberOfLines={2}>{variant.label || key}</Text>
                      <Text style={styles.aiVariantMeta}>{new Date(variant.generated_at || aiGeneratedAt || Date.now()).toLocaleDateString("fr-FR")}</Text>
                      <View style={[styles.aiVariantStatus, publishedAiVariantKey === key ? styles.aiVariantStatusPublished : styles.aiVariantStatusDraft]}>
                        <Text style={styles.aiVariantStatusText}>{publishedAiVariantKey === key ? "Publiée" : publishedAiVariantKey ? "Non publiée" : "Brouillon"}</Text>
                      </View>
                    </Pressable>
                  ))}
                </ScrollView>
                <Pressable accessibilityRole="button" disabled={!selectedAiVariantKey} onPress={publishAiVariant} style={[styles.publishVariantButton, !selectedAiVariantKey && { opacity: 0.5 }]}>
                  <Ionicons name="cloud-upload-outline" size={17} color="#FFFFFF" />
                  <Text style={styles.publishVariantButtonText}>Publier la version sélectionnée</Text>
                </Pressable>
              </>
            ) : null}

            {aiStudio?.marketing ? (
              <View style={styles.marketingCard}>
                <Text style={styles.aiTitle}>{aiStudio.marketing.headline || "Texte marketing genere"}</Text>
                <Text style={styles.aiText}>{aiStudio.marketing.caption}</Text>
                {aiStudio.marketing.hashtags?.length ? (
                  <Text style={styles.hashtagText}>{aiStudio.marketing.hashtags.join(" ")}</Text>
                ) : null}
                {aiStudio.marketing.video_script?.length ? (
                  <View style={styles.videoScriptBox}>
                    <Text style={styles.aiVariantTitle}>Script video courte</Text>
                    {aiStudio.marketing.video_script.map((line, index) => (
                      <Text key={`${line}-${index}`} style={styles.aiText}>{line}</Text>
                    ))}
                  </View>
                ) : null}
              </View>
            ) : null}
          </SectionCard>

          {/* SECTION : Description */}
          <SectionCard icon="document-text" title="Description" subtitle="Mise en valeur et détails">
            <Field label="Description produit">
              <TextInput
                placeholder="Décrivez le produit, ses bénéfices, son histoire..."
                placeholderTextColor="#64748B"
                style={[styles.input, styles.textarea]}
                value={description}
                onChangeText={setDescription}
                multiline
                textAlignVertical="top"
              />
            </Field>

            <Field label="Caractéristiques (une par ligne)">
              <TextInput
                placeholder={"Matière : 100% coton bio\nOrigine : Portugal\nPoids : 220g"}
                placeholderTextColor="#64748B"
                style={[styles.input, styles.textarea]}
                value={features}
                onChangeText={setFeatures}
                multiline
                textAlignVertical="top"
              />
            </Field>

            <Field label="Politique de retour">
              <TextInput
                placeholder="Conditions de retour..."
                placeholderTextColor="#64748B"
                style={[styles.input, styles.textareaSm]}
                value={returnPolicy}
                onChangeText={setReturnPolicy}
                multiline
                textAlignVertical="top"
              />
            </Field>
          </SectionCard>

          {/* CTA bas */}
          <Pressable accessibilityRole="button" onPress={handleSubmit} style={[styles.bigCta, submitting && { opacity: 0.6 }]} disabled={submitting}>
            <LinearGradient colors={["#7C3AED", "#A855F7", "#EC4899"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.bigCtaGradient}>
              {submitting ? (
                <ActivityIndicator color="#FFFFFF" />
              ) : (
                <>
                  <Ionicons name="rocket" size={18} color="#FFFFFF" />
                  <Text style={styles.bigCtaText}>{isEditing ? "ENREGISTRER LES MODIFICATIONS" : "PUBLIER LE PRODUIT"}</Text>
                </>
              )}
            </LinearGradient>
          </Pressable>

          <View style={{ height: 40 }} />
        </ScrollView>
      </KeyboardAvoidingView>

      {/* MODAL CASCADE CATÉGORIES */}
      <Modal visible={catModalOpen} animationType="slide" onRequestClose={() => setCatModalOpen(false)} transparent>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Choisir une catégorie</Text>
              <Pressable accessibilityRole="button" onPress={() => setCatModalOpen(false)} style={styles.iconBtn}>
                <Ionicons name="close" size={18} color="#F8FAFC" />
              </Pressable>
            </View>

            {/* Breadcrumb */}
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.crumbWrap}>
              <Pressable accessibilityRole="button" onPress={() => goBackCrumb(-1)} style={styles.crumbChip}>
                <Ionicons name="home" size={11} color="#A855F7" />
                <Text style={styles.crumbText}>Racines</Text>
              </Pressable>
              {crumbs.map((c, i) => (
                <React.Fragment key={c.id}>
                  <Ionicons name="chevron-forward" size={11} color="#64748B" />
                  <Pressable accessibilityRole="button" onPress={() => goBackCrumb(i)} style={styles.crumbChip}>
                    <Text style={styles.crumbText} numberOfLines={1}>{c.nom}</Text>
                  </Pressable>
                </React.Fragment>
              ))}
            </ScrollView>

            {loadingCats ? (
              <View style={{ paddingVertical: 40 }}>
                <ActivityIndicator color="#A855F7" />
              </View>
            ) : (
              <ScrollView style={{ maxHeight: 420 }} showsVerticalScrollIndicator={false}>
                {currentList.length === 0 ? (
                  <Text style={styles.emptyText}>Aucune sous-catégorie disponible.</Text>
                ) : (
                  currentList.map((c) => (
                    <Pressable
                      key={c.id}
                      accessibilityRole="button"
                      onPress={() => openChildren(c)}
                      style={styles.catRow}
                    >
                      <View style={[styles.catIcon, c.is_leaf && { backgroundColor: "rgba(34,197,94,0.18)" }]}>
                        <Ionicons name={c.is_leaf ? "checkmark" : "folder"} size={14} color={c.is_leaf ? "#22C55E" : "#A855F7"} />
                      </View>
                      <Text style={styles.catLabel}>{c.nom}</Text>
                      {c.is_leaf ? (
                        <Text style={styles.leafTag}>FINAL</Text>
                      ) : (
                        <Ionicons name="chevron-forward" size={16} color="#64748B" />
                      )}
                    </Pressable>
                  ))
                )}
              </ScrollView>
            )}
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

// ---------------------------------------------------------------------
// Sous-composants
// ---------------------------------------------------------------------
function SectionCard({
  icon,
  title,
  subtitle,
  children,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  title: string;
  subtitle?: string;
  children: React.ReactNode;
}) {
  return (
    <View style={styles.section}>
      <View style={styles.sectionHeader}>
        <View style={styles.sectionIcon}>
          <Ionicons name={icon} size={14} color="#A855F7" />
        </View>
        <View style={{ flex: 1 }}>
          <Text style={styles.sectionTitle}>{title}</Text>
          {subtitle ? <Text style={styles.sectionSub}>{subtitle}</Text> : null}
        </View>
      </View>
      <View style={styles.sectionBody}>{children}</View>
    </View>
  );
}

function Field({ label, children, flex }: { label: string; children: React.ReactNode; flex?: boolean }) {
  return (
    <View style={[styles.field, flex && { flex: 1 }]}>
      <Text style={styles.fieldLabel}>{label}</Text>
      {children}
    </View>
  );
}

function formatSqlDateTime(date: Date) {
  const pad = (value: number) => String(value).padStart(2, "0");
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:00`;
}

function DateTimeFields({ label, value, onChange }: { label: string; value: string; onChange: (value: string) => void }) {
  const parse = useCallback((input: string) => {
    const match = input.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
    const date = match ? null : new Date();
    return {
      day: match?.[3] || String(date!.getDate()).padStart(2, "0"),
      month: match?.[2] || String(date!.getMonth() + 1).padStart(2, "0"),
      year: match?.[1] || String(date!.getFullYear()),
      hour: match?.[4] || String(date!.getHours()).padStart(2, "0"),
      minute: match?.[5] || String(date!.getMinutes()).padStart(2, "0"),
    };
  }, []);
  const [parts, setParts] = useState(() => parse(value));
  useEffect(() => setParts(parse(value)), [parse, value]);
  const update = (key: keyof typeof parts, raw: string, maxLength: number) => {
    const next = { ...parts, [key]: raw.replace(/\D/g, "").slice(0, maxLength) };
    setParts(next);
    if (next.day && next.month && next.year.length === 4 && next.hour && next.minute) {
      onChange(`${next.year}-${next.month.padStart(2, "0")}-${next.day.padStart(2, "0")} ${next.hour.padStart(2, "0")}:${next.minute.padStart(2, "0")}:00`);
    }
  };
  return (
    <Field label={label}>
      <View style={styles.dateTimeRow}>
        <DatePart label="Jour" value={parts.day} maxLength={2} onChange={(v) => update("day", v, 2)} />
        <DatePart label="Mois" value={parts.month} maxLength={2} onChange={(v) => update("month", v, 2)} />
        <DatePart label="Annee" value={parts.year} maxLength={4} onChange={(v) => update("year", v, 4)} wide />
        <DatePart label="Heure" value={parts.hour} maxLength={2} onChange={(v) => update("hour", v, 2)} />
        <DatePart label="Minute" value={parts.minute} maxLength={2} onChange={(v) => update("minute", v, 2)} />
      </View>
    </Field>
  );
}

function DatePart({ label, value, maxLength, onChange, wide }: { label: string; value: string; maxLength: number; onChange: (value: string) => void; wide?: boolean }) {
  return (
    <View style={[styles.datePart, wide && styles.datePartWide]}>
      <Text style={styles.datePartLabel}>{label}</Text>
      <TextInput value={value} onChangeText={onChange} maxLength={maxLength} keyboardType="number-pad" style={styles.datePartInput} />
    </View>
  );
}

function ChipsPreview({ label, items, accent }: { label: string; items: string; accent: string }) {
  const arr = items.split(/[,;|]/).map((s) => s.trim()).filter(Boolean);
  if (arr.length === 0) return null;
  return (
    <View style={styles.chipsRow}>
      {arr.map((it, i) => (
        <View key={`${label}-${i}-${it}`} style={[styles.chip, { borderColor: accent + "60", backgroundColor: accent + "20" }]}>
          <Text style={[styles.chipText, { color: accent }]}>{it}</Text>
        </View>
      ))}
    </View>
  );
}

function MediaTile({
  media,
  onPress,
  onClear,
  placeholder,
  tall,
}: {
  media: MediaItem | null;
  onPress: () => void;
  onClear: () => void;
  placeholder: string;
  tall?: boolean;
}) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={[styles.mediaTile, tall && { height: 180 }]}>
      {media ? (
        <>
          <Image source={{ uri: media.uri }} style={StyleSheet.absoluteFillObject} resizeMode="cover" />
          <Pressable accessibilityRole="button" onPress={onClear} style={styles.mediaClear}>
            <Ionicons name="close" size={14} color="#F8FAFC" />
          </Pressable>
        </>
      ) : (
        <>
          <Ionicons name="cloud-upload-outline" size={26} color="#A855F7" />
          <Text style={styles.mediaPlaceholder}>{placeholder}</Text>
        </>
      )}
    </Pressable>
  );
}

// ---------------------------------------------------------------------
// Styles
// ---------------------------------------------------------------------
const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: "#0B1120" },
  header: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    paddingHorizontal: 14,
    paddingVertical: 14,
    borderBottomWidth: 1,
    borderBottomColor: "rgba(148,163,184,0.12)",
  },
  iconBtn: {
    width: 36,
    height: 36,
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(148,163,184,0.12)",
  },
  headerEyebrow: { color: "#A855F7", fontSize: 10, fontWeight: "900", letterSpacing: 1.4 },
  headerTitle: { color: "#F8FAFC", fontSize: 16, fontWeight: "900", marginTop: 2 },
  toggleRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    paddingVertical: 8,
    paddingHorizontal: 10,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.25)",
    backgroundColor: "rgba(15,23,42,0.4)",
    marginBottom: 8,
  },
  toggleRowActive: {
    borderColor: "rgba(34,197,94,0.6)",
    backgroundColor: "rgba(34,197,94,0.12)",
  },
  toggleLabel: { color: "#F8FAFC", fontSize: 12, fontWeight: "700" },
  publishBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 999,
    backgroundColor: "#FACC15",
  },
  publishBtnText: { color: "#0F172A", fontSize: 12, fontWeight: "900" },

  scroll: { padding: 14, paddingBottom: 60 },

  section: {
    backgroundColor: "rgba(15,23,42,0.6)",
    borderRadius: 18,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
    marginBottom: 14,
    overflow: "hidden",
  },
  sectionHeader: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    paddingHorizontal: 14,
    paddingVertical: 12,
    borderBottomWidth: 1,
    borderBottomColor: "rgba(148,163,184,0.10)",
    backgroundColor: "rgba(124,58,237,0.06)",
  },
  sectionIcon: {
    width: 30,
    height: 30,
    borderRadius: 10,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(168,85,247,0.18)",
  },
  sectionTitle: { color: "#F8FAFC", fontSize: 13, fontWeight: "900" },
  sectionSub: { color: "#94A3B8", fontSize: 10.5, fontWeight: "600", marginTop: 2 },
  sectionBody: { padding: 14 },

  field: { marginBottom: 12 },
  fieldLabel: { color: "#94A3B8", fontSize: 11, fontWeight: "800", marginBottom: 6, textTransform: "uppercase", letterSpacing: 0.5 },
  dateTimeRow: { flexDirection: "row", gap: 6, alignItems: "flex-end" },
  datePart: { flex: 1, gap: 4 },
  datePartWide: { flex: 1.45 },
  datePartLabel: { color: "#64748B", fontSize: 8.5, fontWeight: "800", textAlign: "center" },
  datePartInput: { minHeight: 42, borderRadius: 10, borderWidth: 1, borderColor: "#263246", backgroundColor: "#101827", color: "#F8FAFC", textAlign: "center", fontSize: 12, fontWeight: "900", paddingHorizontal: 4 },
  input: {
    backgroundColor: "rgba(148,163,184,0.08)",
    borderRadius: 12,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.18)",
    paddingHorizontal: 12,
    paddingVertical: Platform.OS === "ios" ? 12 : 10,
    color: "#F8FAFC",
    fontSize: 13,
    fontWeight: "600",
  },
  textarea: { minHeight: 90 },
  textareaSm: { minHeight: 60 },

  row2: { flexDirection: "row", gap: 10 },

  skuRow: { flexDirection: "row", alignItems: "center", gap: 8 },
  skuBtn: {
    width: 44,
    height: 44,
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(168,85,247,0.18)",
    borderWidth: 1,
    borderColor: "rgba(168,85,247,0.40)",
  },

  catSelector: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    paddingHorizontal: 12,
    paddingVertical: 14,
    borderRadius: 12,
    backgroundColor: "rgba(168,85,247,0.10)",
    borderWidth: 1,
    borderColor: "rgba(168,85,247,0.40)",
  },
  catSelectorText: { flex: 1, color: "#F8FAFC", fontSize: 12.5, fontWeight: "700" },

  discountBadge: {
    alignSelf: "flex-start",
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
    backgroundColor: "rgba(250,204,21,0.18)",
    borderWidth: 1,
    borderColor: "rgba(250,204,21,0.45)",
    marginBottom: 10,
    marginTop: -4,
  },
  discountText: { color: "#FACC15", fontSize: 11, fontWeight: "900" },

  chipsRow: { flexDirection: "row", flexWrap: "wrap", gap: 6, marginTop: -6, marginBottom: 6 },
  chip: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999, borderWidth: 1 },
  chipText: { fontSize: 11, fontWeight: "800" },

  mediaSub: { color: "#CBD5E1", fontSize: 11.5, fontWeight: "800", marginBottom: 6, marginTop: 4 },
  mediaTile: {
    height: 120,
    borderRadius: 14,
    borderWidth: 1.5,
    borderStyle: "dashed",
    borderColor: "rgba(168,85,247,0.45)",
    backgroundColor: "rgba(168,85,247,0.06)",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    marginBottom: 12,
    overflow: "hidden",
  },
  mediaPlaceholder: { color: "#A855F7", fontSize: 11, fontWeight: "800" },
  mediaClear: {
    position: "absolute",
    top: 8,
    right: 8,
    width: 26,
    height: 26,
    borderRadius: 13,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(15,23,42,0.85)",
  },

  galleryWrap: { flexDirection: "row", flexWrap: "wrap", gap: 8, marginBottom: 12 },
  galleryItem: {
    width: 78,
    height: 78,
    borderRadius: 12,
    backgroundColor: "rgba(148,163,184,0.10)",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.25)",
    overflow: "hidden",
    alignItems: "center",
    justifyContent: "center",
  },
  galleryAdd: { borderStyle: "dashed", borderColor: "rgba(168,85,247,0.55)", backgroundColor: "rgba(168,85,247,0.08)" },
  galleryRemove: {
    position: "absolute",
    top: 4,
    right: 4,
    width: 22,
    height: 22,
    borderRadius: 11,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(15,23,42,0.85)",
  },

  videoBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    paddingHorizontal: 12,
    paddingVertical: 14,
    borderRadius: 12,
    borderWidth: 1.5,
    borderStyle: "dashed",
    borderColor: "rgba(168,85,247,0.45)",
    backgroundColor: "rgba(168,85,247,0.06)",
  },
  videoBtnText: { flex: 1, color: "#F8FAFC", fontSize: 12, fontWeight: "700" },

  qualityHero: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    padding: 12,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: "rgba(168,85,247,0.26)",
    backgroundColor: "rgba(168,85,247,0.10)",
    marginBottom: 10,
  },
  scoreRing: {
    width: 70,
    height: 70,
    borderRadius: 35,
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 2,
    borderColor: "rgba(250,204,21,0.72)",
    backgroundColor: "rgba(15,23,42,0.72)",
  },
  scoreNumber: { color: "#F8FAFC", fontSize: 22, fontWeight: "900" },
  scoreLabel: { color: "#FACC15", fontSize: 10, fontWeight: "900", marginTop: -2 },
  aiTitle: { color: "#F8FAFC", fontSize: 14, fontWeight: "900", marginBottom: 4 },
  aiText: { color: "#CBD5E1", fontSize: 12, fontWeight: "600", lineHeight: 18 },
  aiButton: {
    alignSelf: "flex-start",
    flexDirection: "row",
    alignItems: "center",
    gap: 7,
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderRadius: 999,
    backgroundColor: "#7C3AED",
    marginTop: 8,
  },
  aiButtonText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" },
  aiHintList: {
    gap: 7,
    padding: 10,
    borderRadius: 14,
    backgroundColor: "rgba(15,23,42,0.52)",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
    marginBottom: 10,
  },
  aiHintRow: { flexDirection: "row", alignItems: "flex-start", gap: 8 },
  aiHintText: { flex: 1, color: "#CBD5E1", fontSize: 11.5, fontWeight: "700", lineHeight: 17 },
  aiVariantsRow: { gap: 10, paddingRight: 6, paddingVertical: 4 },
  aiVariantCard: {
    width: 126,
    padding: 8,
    borderRadius: 14,
    backgroundColor: "rgba(15,23,42,0.68)",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.16)",
  },
  qualityReportCard: { marginTop: 12, padding: 12, borderRadius: 8, backgroundColor: "rgba(15,23,42,0.72)", borderWidth: 1, borderColor: "rgba(168,85,247,0.24)", gap: 10 },
  qualityDecisionRow: { flexDirection: "row", alignItems: "center", gap: 10 },
  qualityDecisionIcon: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center" },
  qualityAccepted: { backgroundColor: "#16A34A" }, qualityWarning: { backgroundColor: "#D97706" }, qualityRejected: { backgroundColor: "#DC2626" },
  qualityDecisionTitle: { color: "#F8FAFC", fontSize: 13, fontWeight: "900" }, qualityDecisionSubtitle: { color: "#94A3B8", fontSize: 10, marginTop: 2 }, qualityDecisionScore: { color: "#E9D5FF", fontSize: 15, fontWeight: "900" },
  qualityBadges: { flexDirection: "row", flexWrap: "wrap", gap: 6 }, qualityBadge: { flexDirection: "row", alignItems: "center", gap: 4, backgroundColor: "rgba(245,158,11,0.14)", paddingHorizontal: 8, paddingVertical: 5, borderRadius: 12 }, qualityBadgeText: { color: "#FDE68A", fontSize: 9.5, fontWeight: "900" },
  qualityChecksGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 }, qualityCheckItem: { width: "48%", padding: 8, borderRadius: 7, backgroundColor: "rgba(30,41,59,0.64)" }, qualityCheckTop: { flexDirection: "row", justifyContent: "space-between", gap: 5 }, qualityCheckName: { color: "#CBD5E1", fontSize: 9.5, fontWeight: "800" }, qualityCheckScore: { color: "#C4B5FD", fontSize: 9.5, fontWeight: "900" }, qualityProgress: { height: 3, borderRadius: 2, backgroundColor: "#334155", overflow: "hidden", marginTop: 6 }, qualityProgressFill: { height: "100%", backgroundColor: "#A855F7" }, qualityCheckLabel: { color: "#64748B", fontSize: 8.5, marginTop: 5 },
  qualityMessage: { flexDirection: "row", alignItems: "flex-start", gap: 7 }, qualityReasonText: { flex: 1, color: "#FCA5A5", fontSize: 10.5, lineHeight: 15 }, qualityRecommendationText: { flex: 1, color: "#FDE68A", fontSize: 10.5, lineHeight: 15 },
  policyNotice: { flexDirection: "row", alignItems: "flex-start", gap: 7, padding: 9, borderRadius: 7, backgroundColor: "rgba(126,34,206,0.12)" }, policyNoticeText: { flex: 1, color: "#C4B5FD", fontSize: 9.5, lineHeight: 14 },
  seoBox: { paddingTop: 8, borderTopWidth: 1, borderTopColor: "rgba(148,163,184,0.12)" }, seoTitle: { color: "#F8FAFC", fontSize: 10.5, fontWeight: "900", marginBottom: 4 }, seoText: { color: "#94A3B8", fontSize: 9.5, lineHeight: 14 },
  aiVariantCardSelected: { borderColor: "#C084FC", backgroundColor: "rgba(126,34,206,0.20)" },
  aiVariantImage: {
    width: "100%",
    height: 96,
    borderRadius: 11,
    backgroundColor: "#FFFFFF",
    marginBottom: 8,
  },
  aiVariantTitle: { color: "#F8FAFC", fontSize: 11.5, fontWeight: "900", lineHeight: 15 },
  aiVariantMeta: { color: "#94A3B8", fontSize: 10, fontWeight: "700", marginTop: 3 },
  aiVariantStatus: { alignSelf: "flex-start", paddingHorizontal: 7, paddingVertical: 3, borderRadius: 10, marginTop: 7 },
  aiVariantStatusDraft: { backgroundColor: "rgba(148,163,184,0.16)" },
  aiVariantStatusPublished: { backgroundColor: "rgba(34,197,94,0.18)" },
  aiVariantStatusText: { color: "#E2E8F0", fontSize: 9, fontWeight: "900" },
  publishVariantButton: { minHeight: 44, marginTop: 10, borderRadius: 7, backgroundColor: "#7E22CE", flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8, paddingHorizontal: 14 },
  publishVariantButtonText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  marketingCard: {
    gap: 7,
    padding: 12,
    borderRadius: 16,
    backgroundColor: "rgba(236,72,153,0.08)",
    borderWidth: 1,
    borderColor: "rgba(236,72,153,0.22)",
    marginTop: 10,
  },
  hashtagText: { color: "#A855F7", fontSize: 11.5, fontWeight: "900", lineHeight: 17 },
  videoScriptBox: {
    gap: 5,
    padding: 10,
    borderRadius: 12,
    backgroundColor: "rgba(15,23,42,0.58)",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
  },

  bigCta: { borderRadius: 16, overflow: "hidden", marginTop: 6 },
  bigCtaGradient: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 10,
    paddingVertical: 16,
  },
  bigCtaText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900", letterSpacing: 1 },

  // Modal cascade
  modalBackdrop: { flex: 1, backgroundColor: "rgba(4,6,10,0.7)", justifyContent: "flex-end" },
  modalCard: {
    backgroundColor: "#0B1120",
    borderTopLeftRadius: 22,
    borderTopRightRadius: 22,
    padding: 16,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.18)",
  },
  modalHeader: { flexDirection: "row", alignItems: "center", gap: 10, marginBottom: 10 },
  modalTitle: { flex: 1, color: "#F8FAFC", fontSize: 15, fontWeight: "900" },
  crumbWrap: { flexDirection: "row", alignItems: "center", gap: 6, paddingVertical: 6 },
  crumbChip: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
    backgroundColor: "rgba(168,85,247,0.14)",
    borderWidth: 1,
    borderColor: "rgba(168,85,247,0.30)",
    maxWidth: 160,
  },
  crumbText: { color: "#A855F7", fontSize: 11, fontWeight: "800" },
  catRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    paddingVertical: 12,
    paddingHorizontal: 10,
    borderRadius: 12,
    backgroundColor: "rgba(148,163,184,0.06)",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.10)",
    marginBottom: 8,
  },
  catIcon: {
    width: 32,
    height: 32,
    borderRadius: 10,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(168,85,247,0.18)",
  },
  catLabel: { flex: 1, color: "#F8FAFC", fontSize: 13, fontWeight: "700" },
  leafTag: {
    color: "#22C55E",
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 0.6,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 6,
    backgroundColor: "rgba(34,197,94,0.14)",
  },
  emptyText: { color: "#94A3B8", textAlign: "center", paddingVertical: 30, fontSize: 12 },
});
