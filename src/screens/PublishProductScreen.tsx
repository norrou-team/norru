import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import {
  ActivityIndicator,
  Alert,
  Image,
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
import { Ionicons } from "@expo/vector-icons";
import { SafeAreaView } from "react-native-safe-area-context";
import * as ImagePicker from "expo-image-picker";

import { apiGetJson, apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { apiUrls, rebaseLocalUrl } from "../config/api";
import { useAuth } from "../auth/AuthContext";
import { useTheme } from "../context/ThemeContext";
import { vendorPalette, type VendorPalette } from "./dashboard/vendorUi";

type MediaItem = { uri: string; type: "image" | "video"; name?: string; mimeType?: string; remote?: boolean };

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

type Props = {
  boutiqueId: number;
  typeBoutiqueId: number;
  editProductId?: number;
  onClose?: () => void;
  onPublished?: (productId: number) => void;
};

type FullProduct = {
  name: string; sku: string; price: number; old_price: number; currency: ProductCurrency; qty: number;
  description: string; features: string; return_policy: string; image: string; video: string; thumb: string;
  gallery: string[]; sizes: string[]; colors: string[]; online: boolean;
  color_photos?: Array<{ color: string; photos: string[] }>;
  offer: { active: boolean; pct: number; start: string; end: string };
  wholesale: { active: boolean; min_qty: number; price: number; discount: number };
  affiliate: { active: boolean; type: "percent" | "fixed"; standard: number; ambassador: number; coupons: boolean; ambassador_coupons: boolean } | null;
  category: { id: number; path: Array<{ id: number; nom: string }> };
};

const num = (v: string) => parseFloat(String(v).replace(",", "."));
const fmtNum = (n: number) => (n > 0 ? String(n).replace(".", ",") : "");

function formatSqlDateTime(date: Date) {
  const pad = (value: number) => String(value).padStart(2, "0");
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:00`;
}

// ---------------------------------------------------------------------
// Composant principal
// ---------------------------------------------------------------------
export default function PublishProductScreen({ boutiqueId, typeBoutiqueId, editProductId, onClose, onPublished }: Props) {
  const { sessionId } = useAuth();
  const { mode } = useTheme();
  const p = useMemo(() => vendorPalette(mode === "dark"), [mode]);
  const st = useMemo(() => makeStyles(p), [p]);
  const isEditing = Number.isFinite(editProductId) && (editProductId ?? 0) > 0;

  // -------- Catégories --------
  const [crumbs, setCrumbs] = useState<CategoryNode[]>([]);
  const [currentList, setCurrentList] = useState<CategoryNode[]>([]);
  const [chosenLeaf, setChosenLeaf] = useState<CategoryNode | null>(null);
  const [chosenPath, setChosenPath] = useState<string[]>([]);
  const [loadingCats, setLoadingCats] = useState(false);
  const [catModalOpen, setCatModalOpen] = useState(false);

  // -------- Champs produit --------
  const [name, setName] = useState("");
  const [description, setDescription] = useState("");
  const [features, setFeatures] = useState("");
  const [returnPolicy, setReturnPolicy] = useState("Retour gratuit sous 14 jours.");
  const [priceOld, setPriceOld] = useState("");
  const [priceNow, setPriceNow] = useState("");
  const [productCurrency, setProductCurrency] = useState<ProductCurrency>("CDF");
  const [stockQty, setStockQty] = useState("1");
  const [sku, setSku] = useState("");
  const [sizesText, setSizesText] = useState("");
  const [colorsText, setColorsText] = useState("");
  const [mainImage, setMainImage] = useState<MediaItem | null>(null);
  const [gallery, setGallery] = useState<MediaItem[]>([]);
  // Photos par couleur, clé = nom de couleur en minuscules (« noir » → photos du modèle noir).
  const [colorPhotos, setColorPhotos] = useState<Record<string, MediaItem[]>>({});
  const pickColorPhotos = async (color: string) => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) { Alert.alert("Photos", "Autorisez l'accès aux photos."); return; }
    const key = color.toLowerCase();
    const room = 6 - (colorPhotos[key]?.length ?? 0);
    if (room <= 0) return;
    const res = await ImagePicker.launchImageLibraryAsync({ mediaTypes: "images", allowsMultipleSelection: true, selectionLimit: room, quality: 0.85 });
    if (res.canceled) return;
    const items: MediaItem[] = res.assets.map((a) => ({ uri: a.uri, type: "image", name: a.fileName || undefined, mimeType: a.mimeType || undefined }));
    setColorPhotos((prev) => ({ ...prev, [key]: [...(prev[key] ?? []), ...items].slice(0, 6) }));
  };
  const [thumb, setThumb] = useState<MediaItem | null>(null);
  const [video, setVideo] = useState<MediaItem | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [online, setOnline] = useState(true);
  const [onlineBusy, setOnlineBusy] = useState(false);
  const [loadingProduct, setLoadingProduct] = useState(isEditing);
  const [showAdvanced, setShowAdvanced] = useState(false);

  const [offerActive, setOfferActive] = useState(false);
  const [offerPct, setOfferPct] = useState("");
  const [offerStart, setOfferStart] = useState("");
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
  const [originalCurrency, setOriginalCurrency] = useState<ProductCurrency | null>(null);

  useEffect(() => {
    if (!offerActive || offerStart || offerEnd) return;
    const start = new Date();
    setOfferStart(formatSqlDateTime(start));
    setOfferEnd(formatSqlDateTime(new Date(start.getTime() + 7 * 24 * 60 * 60 * 1000)));
  }, [offerActive, offerEnd, offerStart]);

  const generatedSku = useMemo(() => {
    const slugBase = (name || "PRD").toUpperCase().replace(/[^A-Z0-9]+/g, "").slice(0, 6) || "PRD";
    const catTag = chosenLeaf ? String(chosenLeaf.id).padStart(4, "0") : "0000";
    return `${slugBase}-${catTag}-${Math.floor(1000 + Math.random() * 9000)}`;
  }, [name, chosenLeaf]);

  useEffect(() => {
    if (!sku && !isEditing) setSku(generatedSku);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [generatedSku]);

  // -------- Préremplissage complet en modification --------
  useEffect(() => {
    if (!isEditing) return;
    let alive = true;
    (async () => {
      const res = await apiPostJson<{ success?: boolean; error?: string; product?: FullProduct }>(
        endpoints.products.productsAdmin.path,
        { action: "get", seller_id: boutiqueId, product_id: editProductId },
        { sessionId, timeoutMs: 12000 }
      );
      if (!alive) return;
      setLoadingProduct(false);
      if (!res.ok || !res.data?.success || !res.data.product) {
        Alert.alert("Produit introuvable", res.ok ? res.data?.error || "Impossible de charger ce produit." : res.error);
        return;
      }
      const d = res.data.product;
      setName(d.name);
      setSku(d.sku);
      setDescription(d.description);
      setFeatures(d.features);
      if (d.return_policy) setReturnPolicy(d.return_policy);
      setPriceNow(fmtNum(d.price));
      setPriceOld(fmtNum(d.old_price));
      setProductCurrency(d.currency);
      setOriginalCurrency(d.currency);
      setStockQty(String(d.qty));
      setSizesText(d.sizes.join(", "));
      setColorsText(d.colors.join(", "));
      if (d.color_photos?.length) {
        const map: Record<string, MediaItem[]> = {};
        for (const g of d.color_photos) map[g.color.toLowerCase()] = g.photos.map((u, i) => ({ uri: rebaseLocalUrl(u), type: "image" as const, name: `couleur-${i}.jpg`, remote: true }));
        setColorPhotos(map);
      }
      setOnline(d.online);
      if (d.image) setMainImage({ uri: rebaseLocalUrl(d.image), type: "image", name: "main.jpg", remote: true });
      if (d.thumb) setThumb({ uri: rebaseLocalUrl(d.thumb), type: "image", name: "thumb.jpg", remote: true });
      if (d.gallery.length) setGallery(d.gallery.map((u) => ({ uri: rebaseLocalUrl(u), type: "image" as const, name: "img.jpg", remote: true })));
      if (d.video) setVideo({ uri: rebaseLocalUrl(d.video), type: "video", name: "video.mp4", remote: true });
      if (d.category?.id) {
        setChosenLeaf({ id: d.category.id, nom: d.category.path[d.category.path.length - 1]?.nom || "Catégorie", slug: "", is_leaf: true, has_children: false });
        setChosenPath(d.category.path.map((c) => c.nom));
      }
      if (d.offer.active) { setOfferActive(true); setOfferPct(d.offer.pct ? String(Math.round(d.offer.pct)) : ""); setOfferStart(d.offer.start || ""); setOfferEnd(d.offer.end || ""); }
      if (d.wholesale.active) { setWholesaleActive(true); setWholesaleMinQty(String(d.wholesale.min_qty || "")); setWholesalePrice(fmtNum(d.wholesale.price)); setWholesaleDiscount(d.wholesale.discount ? String(d.wholesale.discount) : ""); }
      if (d.affiliate) {
        setAffiliateActive(d.affiliate.active);
        setAffiliateCommissionType(d.affiliate.type === "fixed" ? "fixed" : "percent");
        setAffiliateCommission(String(d.affiliate.standard));
        setAmbassadorCommission(String(d.affiliate.ambassador));
        setAffiliateCoupons(d.affiliate.coupons);
        setAmbassadorCoupons(d.affiliate.ambassador_coupons);
      }
      if (d.offer.active || d.wholesale.active || d.affiliate?.active || d.features || d.sizes.length || d.colors.length) setShowAdvanced(true);
    })();
    return () => { alive = false; };
  }, [isEditing, editProductId, boutiqueId, sessionId]);

  // -------- Catégories : racines --------
  useEffect(() => {
    let alive = true;
    (async () => {
      setLoadingCats(true);
      const res = await apiGetJson<CategoriesResponse>(
        `/nouru_/app/api_php/ajax_categories_root.php?type_boutique_id=${typeBoutiqueId}&boutique_id=${boutiqueId}`,
        { sessionId, timeoutMs: 8000 }
      );
      if (!alive) return;
      setLoadingCats(false);
      if (res.ok && res.data.success) { setCurrentList(res.data.rows); setCrumbs([]); }
    })();
    return () => { alive = false; };
  }, [boutiqueId, typeBoutiqueId, sessionId]);

  const openCategoryModal = useCallback(async () => {
    setCatModalOpen(true);
    if (crumbs.length > 0 || currentList.length === 0) {
      setLoadingCats(true);
      const res = await apiGetJson<CategoriesResponse>(
        `/nouru_/app/api_php/ajax_categories_root.php?type_boutique_id=${typeBoutiqueId}&boutique_id=${boutiqueId}`,
        { sessionId, timeoutMs: 8000 }
      );
      setLoadingCats(false);
      if (res.ok && res.data.success) { setCrumbs([]); setCurrentList(res.data.rows); }
    }
  }, [boutiqueId, crumbs.length, currentList.length, sessionId, typeBoutiqueId]);

  const openChildren = useCallback(
    async (parent: CategoryNode) => {
      if (parent.is_leaf) {
        setChosenLeaf(parent);
        setChosenPath([...crumbs.map((c) => c.nom), parent.nom]);
        setCatModalOpen(false);
        return;
      }
      setLoadingCats(true);
      const res = await apiGetJson<CategoriesResponse>(
        `/nouru_/app/api_php/ajax_categories_children.php?parent_id=${parent.id}&type_boutique_id=${typeBoutiqueId}`,
        { sessionId, timeoutMs: 8000 }
      );
      setLoadingCats(false);
      if (res.ok && res.data.success) { setCrumbs((prev) => [...prev, parent]); setCurrentList(res.data.rows); }
      else Alert.alert("Catégories", res.ok ? (res.data as any).error : res.error);
    },
    [crumbs, sessionId, typeBoutiqueId]
  );

  const goBackCrumb = useCallback(
    async (toIndex: number) => {
      setLoadingCats(true);
      if (toIndex < 0) {
        const res = await apiGetJson<CategoriesResponse>(`/nouru_/app/api_php/ajax_categories_root.php?type_boutique_id=${typeBoutiqueId}&boutique_id=${boutiqueId}`, { sessionId, timeoutMs: 8000 });
        setLoadingCats(false);
        if (res.ok && res.data.success) { setCrumbs([]); setCurrentList(res.data.rows); }
        return;
      }
      const parent = crumbs[toIndex];
      if (!parent) { setLoadingCats(false); return; }
      const res = await apiGetJson<CategoriesResponse>(`/nouru_/app/api_php/ajax_categories_children.php?parent_id=${parent.id}&type_boutique_id=${typeBoutiqueId}`, { sessionId, timeoutMs: 8000 });
      setLoadingCats(false);
      if (res.ok && res.data.success) { setCrumbs((prev) => prev.slice(0, toIndex + 1)); setCurrentList(res.data.rows); }
    },
    [boutiqueId, crumbs, sessionId, typeBoutiqueId]
  );

  // -------- Médias --------
  const pickImage = useCallback(async (kind: "main" | "gallery") => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) { Alert.alert("Autorisation requise", "Autorisez l'accès aux photos pour continuer."); return; }
    const res = await ImagePicker.launchImageLibraryAsync({ mediaTypes: "images", allowsMultipleSelection: kind === "gallery", quality: 0.85 });
    if (res.canceled) return;
    const items: MediaItem[] = res.assets.map((a) => ({ uri: a.uri, type: "image", name: a.fileName || `photo_${Date.now()}.jpg`, mimeType: a.mimeType || "image/jpeg" }));
    if (kind === "main") setMainImage(items[0]);
    else setGallery((prev) => [...prev, ...items].slice(0, 10));
  }, []);

  const pickVideo = useCallback(async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) { Alert.alert("Autorisation requise", "Autorisez l'accès aux vidéos pour continuer."); return; }
    const res = await ImagePicker.launchImageLibraryAsync({ mediaTypes: "videos", quality: 0.8, videoMaxDuration: 60 });
    if (res.canceled) return;
    const a = res.assets[0];
    setVideo({ uri: a.uri, type: "video", name: a.fileName || `video_${Date.now()}.mp4`, mimeType: a.mimeType || "video/mp4" });
  }, []);

  // -------- En ligne / hors ligne (modification) --------
  const toggleOnline = useCallback(async (value: boolean) => {
    if (!isEditing || onlineBusy) return;
    setOnline(value);
    setOnlineBusy(true);
    const res = await apiPostJson<{ success?: boolean; error?: string; active?: boolean }>(
      endpoints.products.productsAdmin.path,
      { action: "toggle_active", seller_id: boutiqueId, product_id: editProductId, active: value },
      { sessionId, timeoutMs: 10000 }
    );
    setOnlineBusy(false);
    if (!res.ok || !res.data?.success) {
      setOnline(!value);
      Alert.alert("Action impossible", res.ok ? res.data?.error || "Réessayez dans un instant." : res.error);
    }
  }, [boutiqueId, editProductId, isEditing, onlineBusy, sessionId]);

  // -------- Validation + envoi --------
  const validate = useCallback((): string | null => {
    if (!mainImage) return "Ajoutez la photo principale.";
    if (!name.trim()) return "Donnez un nom au produit.";
    if (!chosenLeaf) return "Choisissez la catégorie du produit.";
    const pn = num(priceNow);
    if (!pn || pn <= 0) return "Indiquez un prix supérieur à 0.";
    if (priceOld) {
      const po = num(priceOld);
      if (po && po < pn) return "L'ancien prix doit être supérieur au prix actuel.";
    }
    return null;
  }, [chosenLeaf, mainImage, name, priceNow, priceOld]);

  const handleSubmit = useCallback(async () => {
    const err = validate();
    if (err) { Alert.alert("À compléter", err); return; }
    setSubmitting(true);

    let mainUrl = "", thumbUrl = "", videoUrl = "";
    let galleryUrls: string[] = [];
    const colorPhotoPayload: Array<{ color: string; photos: string[] }> = [];
    let aiResult: ProductAiStudio | null = null;
    try {
      if (mainImage) {
        if (mainImage.remote && isEditing) {
          mainUrl = ""; // inchangée : le serveur conserve l'image actuelle
        } else {
          const u = await uploadOneMedia(mainImage, { sessionId, boutiqueId, kind: "image", productName: name, price: priceNow, studioMode: "auto" });
          if (!u?.url) { setSubmitting(false); Alert.alert("Envoi impossible", "La photo principale n'a pas pu être envoyée."); return; }
          mainUrl = u.url;
          aiResult = u.ai ?? null;
          const decision = u.ai?.validation?.decision || u.ai?.quality_report?.decision;
          if (decision === "rejected") {
            setSubmitting(false);
            Alert.alert("Photo principale refusée", (u.ai?.quality_report?.reasons || ["Cette image ne respecte pas le niveau de qualité minimum NOURU."]).join("\n"));
            return;
          }
        }
      }
      if (thumb && !(thumb.remote && isEditing)) {
        const u = await uploadOneMedia(thumb, { sessionId, boutiqueId, kind: "image", productName: name, price: priceNow, studioMode: "auto" });
        if (u?.url) thumbUrl = u.url;
      } else if (thumb?.remote) thumbUrl = thumb.uri;
      if (video) {
        if (video.remote && isEditing) videoUrl = "";
        else {
          const u = await uploadOneMedia(video, { sessionId, boutiqueId, kind: "video" });
          if (u?.url) videoUrl = u.url;
        }
      }
      if (gallery.length > 0) {
        const media = await uploadAll(gallery, { sessionId, boutiqueId, kind: "image", productName: name, price: priceNow, studioMode: "auto" });
        galleryUrls = media.map((m) => m.url);
        const seen = new Map<string, number>();
        for (let i = 0; i < media.length; i += 1) {
          const fp = media[i].ai?.quality_report?.fingerprint || "";
          if (!fp) continue;
          if (seen.has(fp)) { setSubmitting(false); Alert.alert("Photo en double", `La photo ${i + 1} est identique à une autre. Retirez-la avant d'enregistrer.`); return; }
          seen.set(fp, i);
        }
      }
      // Photos par couleur : seulement pour les couleurs encore listées.
      for (const color of colorsText.split(/[,;|]/).map((x) => x.trim()).filter(Boolean)) {
        const items = colorPhotos[color.toLowerCase()] ?? [];
        if (!items.length) continue;
        const media = await uploadAll(items, { sessionId, boutiqueId, kind: "image", productName: `${name} ${color}`, price: priceNow, studioMode: "auto" });
        const urls = media.map((m) => m.url).filter(Boolean);
        if (urls.length) colorPhotoPayload.push({ color, photos: urls });
      }
    } catch (e: any) {
      setSubmitting(false);
      Alert.alert("Envoi impossible", e?.message || "Erreur réseau pendant l'envoi des photos.");
      return;
    }

    const payload: any = {
      boutique_id: boutiqueId,
      category_id: chosenLeaf!.id,
      p_name: name.trim(),
      p_description: description.trim(),
      p_features: features.trim(),
      p_return_policy: returnPolicy.trim(),
      p_price: num(priceNow),
      p_price_old: priceOld ? num(priceOld) : null,
      product_currency: productCurrency,
      p_qty: parseInt(stockQty || "1", 10),
      p_sku: sku || generatedSku,
      p_sizes: sizesText.split(/[,;|]/).map((x) => x.trim()).filter(Boolean),
      p_colors: colorsText.split(/[,;|]/).map((x) => x.trim()).filter(Boolean),
      p_color_photos: colorPhotoPayload,
      image_url: mainUrl,
      thumb_url: thumbUrl,
      video_url: videoUrl,
      gallery: galleryUrls,
      ai_studio: aiResult,
      quality_score: Number(aiResult?.quality_report?.score || aiResult?.quality?.score || 0),
      offre_speciale: offerActive ? 1 : 0,
      pourcentage_promo: offerPct ? parseInt(offerPct, 10) : 0,
      start_date: offerStart || null,
      end_date: offerEnd || null,
      wholesale_active: wholesaleActive ? 1 : 0,
      wholesale_min_qty: wholesaleMinQty ? parseInt(wholesaleMinQty, 10) : 0,
      wholesale_price: wholesalePrice ? num(wholesalePrice) : 0,
      wholesale_discount: wholesaleDiscount ? parseInt(wholesaleDiscount, 10) : 0,
      affiliate_active: affiliateActive ? 1 : 0,
      affiliate_commission_type: affiliateCommissionType,
      affiliate_commission: Number(affiliateCommission.replace(",", ".")) || 0,
      ambassador_commission: Number(ambassadorCommission.replace(",", ".")) || 0,
      allow_affiliate_coupons: affiliateCoupons ? 1 : 0,
      allow_ambassador_coupons: ambassadorCoupons ? 1 : 0,
    };
    if (isEditing) payload.product_id = editProductId;

    const res = await apiPostJson<PublishResponse>("/nouru_/app/api_php/publish_product.php", payload, { sessionId, timeoutMs: 20000 });
    setSubmitting(false);
    if (res.ok && res.data.success) {
      Alert.alert(isEditing ? "Produit mis à jour" : "Produit publié", isEditing ? "Vos modifications sont enregistrées." : "Votre produit est en ligne.");
      onPublished?.(res.data.product_id);
    } else {
      const msg = res.ok ? (res.data as any).message || (res.data as any).error || "Enregistrement impossible." : res.error;
      Alert.alert("Enregistrement impossible", String(msg));
    }
  }, [validate, mainImage, thumb, video, gallery, isEditing, sessionId, boutiqueId, name, priceNow, chosenLeaf, description, features, returnPolicy, priceOld, productCurrency, stockQty, sku, generatedSku, sizesText, colorsText, colorPhotos, offerActive, offerPct, offerStart, offerEnd, wholesaleActive, wholesaleMinQty, wholesalePrice, wholesaleDiscount, affiliateActive, affiliateCommissionType, affiliateCommission, ambassadorCommission, affiliateCoupons, ambassadorCoupons, editProductId, onPublished]);

  // Seuls le franc congolais et le dollar sont proposés (aucun produit en euros).
  const currencyChoices: ProductCurrency[] = ["CDF", "USD"];
  const discount = priceOld && priceNow && num(priceOld) > num(priceNow) ? Math.round(((num(priceOld) - num(priceNow)) / num(priceOld)) * 100) : 0;
  const categoryText = chosenPath.length ? chosenPath.join(" › ") : "Choisir la catégorie";

  const input = (label: string, value: string, set: (v: string) => void, extra?: Record<string, any>) => (
    <View style={st.field}>
      <Text style={st.label}>{label}</Text>
      <TextInput value={value} onChangeText={set} placeholderTextColor={p.muted} style={[st.input, extra?.multiline && st.inputMulti]} {...extra} />
    </View>
  );

  const toggle = (title: string, sub: string, value: boolean, set: (v: boolean) => void) => (
    <View style={st.switchRow}>
      <View style={{ flex: 1 }}>
        <Text style={st.switchTitle}>{title}</Text>
        <Text style={st.switchSub}>{sub}</Text>
      </View>
      <Switch value={value} onValueChange={set} trackColor={{ false: p.isDark ? "#3A3A3A" : "#D6D3CC", true: p.accent }} thumbColor="#FFFFFF" />
    </View>
  );

  return (
    <SafeAreaView edges={["top", "left", "right", "bottom"]} style={st.safe}>
      <View style={st.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={onClose} style={st.iconBtn} hitSlop={8}>
          <Ionicons name="chevron-back" size={24} color={p.text} />
        </Pressable>
        <Text style={st.headerTitle}>{isEditing ? "Modifier le produit" : "Nouveau produit"}</Text>
        <View style={{ width: 40 }} />
      </View>

      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === "ios" ? "padding" : undefined}>
        {loadingProduct ? (
          <View style={st.loading}><ActivityIndicator color={p.accent} /><Text style={st.loadingText}>Chargement du produit…</Text></View>
        ) : (
          <ScrollView style={{ flex: 1 }} contentContainerStyle={st.scroll} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
            {isEditing ? (
              <View style={[st.card, online ? null : st.cardOff]}>
                {toggle(online ? "En ligne" : "Hors ligne", online ? "Les clients voient ce produit dans la boutique" : "Ce produit est masqué, plus visible par les clients", online, toggleOnline)}
              </View>
            ) : null}

            {/* 1. Photos */}
            <View style={st.card}>
              <Text style={st.cardTitle}>Photos</Text>
              <Pressable accessibilityRole="button" onPress={() => pickImage("main")} style={st.mainTile}>
                {mainImage ? (
                  <>
                    <Image source={{ uri: mainImage.uri }} style={StyleSheet.absoluteFillObject} resizeMode="cover" />
                    <Pressable accessibilityRole="button" accessibilityLabel="Retirer la photo" onPress={() => setMainImage(null)} style={st.tileClear} hitSlop={6}><Ionicons name="close" size={18} color="#FFFFFF" /></Pressable>
                    <View style={st.tileTag}><Text style={st.tileTagText}>Photo principale</Text></View>
                  </>
                ) : (
                  <>
                    <Ionicons name="camera-outline" size={34} color={p.muted} />
                    <Text style={st.tileHint}>Ajouter la photo principale</Text>
                  </>
                )}
              </Pressable>
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
                {gallery.map((g, i) => (
                  <View key={`${g.uri}-${i}`} style={st.thumbTile}>
                    <Image source={{ uri: g.uri }} style={StyleSheet.absoluteFillObject} resizeMode="cover" />
                    <Pressable accessibilityRole="button" accessibilityLabel="Retirer" onPress={() => setGallery((prev) => prev.filter((_, idx) => idx !== i))} style={st.thumbClear} hitSlop={10}><Ionicons name="close" size={14} color="#FFFFFF" /></Pressable>
                  </View>
                ))}
                {gallery.length < 10 ? (
                  <Pressable accessibilityRole="button" accessibilityLabel="Ajouter des photos" onPress={() => pickImage("gallery")} style={[st.thumbTile, st.thumbAdd]}>
                    <Ionicons name="add" size={28} color={p.text} />
                    <Text style={st.thumbAddText}>{gallery.length}/10</Text>
                  </Pressable>
                ) : null}
              </ScrollView>
              <Pressable accessibilityRole="button" onPress={video ? () => setVideo(null) : pickVideo} style={st.videoRow}>
                <Ionicons name={video ? "checkmark-circle" : "videocam-outline"} size={22} color={video ? p.ok : p.text} />
                <Text style={st.videoText} numberOfLines={1}>{video ? "Vidéo ajoutée · toucher pour retirer" : "Ajouter une courte vidéo (facultatif)"}</Text>
              </Pressable>
            </View>

            {/* 2. Informations */}
            <View style={st.card}>
              <Text style={st.cardTitle}>Informations</Text>
              {input("Nom du produit", name, setName, { placeholder: "Ex. T-shirt en coton, col rond", maxLength: 120 })}
              <View style={st.field}>
                <Text style={st.label}>Catégorie</Text>
                <Pressable accessibilityRole="button" onPress={openCategoryModal} style={st.select}>
                  <Text style={[st.selectText, !chosenLeaf && { color: p.muted }]} numberOfLines={2}>{categoryText}</Text>
                  <Ionicons name="chevron-forward" size={20} color={p.muted} />
                </Pressable>
              </View>
              {input("Description", description, setDescription, { placeholder: "Décrivez le produit : matière, usage, avantages…", multiline: true, textAlignVertical: "top" })}
            </View>

            {/* 3. Prix et stock */}
            <View style={st.card}>
              <Text style={st.cardTitle}>Prix et stock</Text>
              <View style={st.chipsRow}>
                {currencyChoices.map((c) => (
                  <Pressable key={c} accessibilityRole="button" accessibilityState={{ selected: productCurrency === c }} onPress={() => setProductCurrency(c)} hitSlop={4} style={[st.chip, productCurrency === c && st.chipOn]}>
                    <Text style={[st.chipText, productCurrency === c && st.chipTextOn]}>{c}</Text>
                  </Pressable>
                ))}
              </View>
              <View style={st.twoCols}>
                <View style={{ flex: 1 }}>{input("Prix actuel", priceNow, setPriceNow, { keyboardType: "decimal-pad", placeholder: "0" })}</View>
                <View style={{ flex: 1 }}>{input("Ancien prix (barré)", priceOld, setPriceOld, { keyboardType: "decimal-pad", placeholder: "Facultatif" })}</View>
              </View>
              {discount > 0 ? <Text style={st.discount}>{`Réduction affichée : −${discount}%`}</Text> : null}
              {input("Quantité en stock", stockQty, setStockQty, { keyboardType: "number-pad" })}
            </View>

            {/* 4. Options avancées */}
            <Pressable accessibilityRole="button" onPress={() => setShowAdvanced((v) => !v)} style={st.advancedHead}>
              <View style={{ flex: 1 }}>
                <Text style={st.cardTitle}>Options avancées</Text>
                <Text style={st.switchSub}>Tailles, couleurs, promotion, vente en gros, affiliation</Text>
              </View>
              <Ionicons name={showAdvanced ? "chevron-up" : "chevron-down"} size={22} color={p.text} />
            </Pressable>

            {showAdvanced ? (
              <>
                <View style={st.card}>
                  <Text style={st.cardTitle}>Variantes</Text>
                  {input("Tailles (séparées par des virgules)", sizesText, setSizesText, { placeholder: "S, M, L, XL" })}
                  <Chips text={sizesText} p={p} />
                  {input("Couleurs", colorsText, setColorsText, { placeholder: "Noir, Blanc, Rouge" })}
                  <Chips text={colorsText} p={p} />
                  {colorsText.split(/[,;|]/).map((x) => x.trim()).filter(Boolean).length > 0 ? (
                    <View style={{ gap: 8 }}>
                      <Text style={st.label}>Photos par couleur</Text>
                      <Text style={{ color: p.muted, fontSize: 11.5, marginTop: -4 }}>Le client voit ces photos en choisissant la couleur sur la fiche produit.</Text>
                      {Array.from(new Set(colorsText.split(/[,;|]/).map((x) => x.trim()).filter(Boolean))).map((color) => {
                        const items = colorPhotos[color.toLowerCase()] ?? [];
                        return (
                          <View key={color} style={{ gap: 6 }}>
                            <Text style={{ color: p.text, fontSize: 12.5, fontWeight: "800" }}>{`${color} · ${items.length ? `${items.length} photo${items.length > 1 ? "s" : ""}` : "aucune photo"}`}</Text>
                            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
                              {items.map((it, i) => (
                                <View key={`${it.uri}-${i}`} style={{ width: 58, height: 58, borderRadius: 10, overflow: "hidden", backgroundColor: p.bg }}>
                                  <Image source={{ uri: it.uri }} style={{ width: "100%", height: "100%" }} />
                                  <Pressable accessibilityRole="button" accessibilityLabel="Retirer" hitSlop={8} onPress={() => setColorPhotos((prev) => ({ ...prev, [color.toLowerCase()]: (prev[color.toLowerCase()] ?? []).filter((_, idx) => idx !== i) }))} style={st.thumbClear}>
                                    <Ionicons name="close" size={12} color="#FFFFFF" />
                                  </Pressable>
                                </View>
                              ))}
                              {items.length < 6 ? (
                                <Pressable accessibilityRole="button" accessibilityLabel={`Ajouter des photos ${color}`} onPress={() => void pickColorPhotos(color)} style={[{ width: 58, height: 58, borderRadius: 10 }, st.thumbAdd]}>
                                  <Ionicons name="add" size={22} color={p.text} />
                                </Pressable>
                              ) : null}
                            </ScrollView>
                          </View>
                        );
                      })}
                    </View>
                  ) : null}
                </View>

                <View style={st.card}>
                  <Text style={st.cardTitle}>Détails</Text>
                  {input("Caractéristiques (une par ligne)", features, setFeatures, { multiline: true, textAlignVertical: "top", placeholder: "Matière : coton\nOrigine : …" })}
                  {input("Politique de retour", returnPolicy, setReturnPolicy, { multiline: true, textAlignVertical: "top" })}
                  {/* SKU : unique, créé par le serveur à partir de la boutique, jamais modifiable. */}
                  <View style={st.field}>
                    <Text style={st.label}>Référence (SKU)</Text>
                    <View style={st.skuBox}>
                      <Ionicons name="lock-closed-outline" size={13} color={p.muted} />
                      <Text style={st.skuText} selectable>{isEditing && sku ? sku : "Générée automatiquement à l'enregistrement"}</Text>
                    </View>
                    <Text style={st.skuHint}>Unique dans tout Nourú, propre à votre boutique. Elle ne change jamais.</Text>
                  </View>
                </View>

                <View style={st.card}>
                  {toggle("Offre spéciale", "Promotion pendant une durée limitée", offerActive, setOfferActive)}
                  {offerActive ? (
                    <View style={{ gap: 12 }}>
                      {input("Réduction en % (sinon calculée avec l'ancien prix)", offerPct, setOfferPct, { keyboardType: "number-pad", placeholder: "20" })}
                      <DateTimeFields label="Début" value={offerStart} onChange={setOfferStart} p={p} st={st} />
                      <DateTimeFields label="Fin" value={offerEnd} onChange={setOfferEnd} p={p} st={st} />
                    </View>
                  ) : null}
                </View>

                <View style={st.card}>
                  {toggle("Vente en gros", "Prix réservé aux achats en quantité", wholesaleActive, setWholesaleActive)}
                  {wholesaleActive ? (
                    <View style={{ gap: 12 }}>
                      <View style={st.twoCols}>
                        <View style={{ flex: 1 }}>{input("Quantité minimum", wholesaleMinQty, setWholesaleMinQty, { keyboardType: "number-pad", placeholder: "10" })}</View>
                        <View style={{ flex: 1 }}>{input(`Prix en gros (${productCurrency})`, wholesalePrice, setWholesalePrice, { keyboardType: "decimal-pad" })}</View>
                      </View>
                      {input("Réduction en gros % (facultatif)", wholesaleDiscount, setWholesaleDiscount, { keyboardType: "number-pad" })}
                    </View>
                  ) : null}
                </View>

                <View style={st.card}>
                  {toggle("Partager & gagner", "Des clients peuvent promouvoir ce produit contre une commission", affiliateActive, setAffiliateActive)}
                  {affiliateActive ? (
                    <View style={{ gap: 12 }}>
                      <View style={st.chipsRow}>
                        {([["percent", "Pourcentage"], ["fixed", "Montant fixe"]] as const).map(([key, label]) => (
                          <Pressable key={key} accessibilityRole="button" onPress={() => setAffiliateCommissionType(key)} hitSlop={4} style={[st.chip, affiliateCommissionType === key && st.chipOn]}>
                            <Text style={[st.chipText, affiliateCommissionType === key && st.chipTextOn]}>{label}</Text>
                          </Pressable>
                        ))}
                      </View>
                      <View style={st.twoCols}>
                        <View style={{ flex: 1 }}>{input(`Affilié (${affiliateCommissionType === "percent" ? "%" : productCurrency})`, affiliateCommission, setAffiliateCommission, { keyboardType: "decimal-pad" })}</View>
                        <View style={{ flex: 1 }}>{input(`Ambassadeur (${affiliateCommissionType === "percent" ? "%" : productCurrency})`, ambassadorCommission, setAmbassadorCommission, { keyboardType: "decimal-pad" })}</View>
                      </View>
                      {toggle("Coupons des affiliés", "Ils peuvent créer des codes promo", affiliateCoupons, setAffiliateCoupons)}
                      {toggle("Coupons des ambassadeurs", "Ils peuvent créer des codes promo", ambassadorCoupons, setAmbassadorCoupons)}
                    </View>
                  ) : null}
                </View>
              </>
            ) : null}
            <View style={{ height: 24 }} />
          </ScrollView>
        )}
      </KeyboardAvoidingView>

      <View style={st.footer}>
        <Pressable accessibilityRole="button" onPress={handleSubmit} disabled={submitting || loadingProduct} style={[st.cta, (submitting || loadingProduct) && { opacity: 0.6 }]}>
          {submitting ? <ActivityIndicator color="#FFFFFF" /> : <Text style={st.ctaText}>{isEditing ? "Enregistrer les modifications" : "Publier le produit"}</Text>}
        </Pressable>
      </View>

      <Modal visible={catModalOpen} animationType="slide" transparent onRequestClose={() => setCatModalOpen(false)}>
        <View style={st.backdrop}>
          <View style={st.sheet}>
            <View style={st.sheetHead}>
              <Text style={st.sheetTitle}>Catégorie du produit</Text>
              <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={() => setCatModalOpen(false)} style={st.iconBtn} hitSlop={8}><Ionicons name="close" size={22} color={p.text} /></Pressable>
            </View>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={st.crumbs}>
              <Pressable accessibilityRole="button" onPress={() => goBackCrumb(-1)} style={st.crumb}><Text style={st.crumbText}>Toutes</Text></Pressable>
              {crumbs.map((c, i) => (
                <React.Fragment key={c.id}>
                  <Ionicons name="chevron-forward" size={14} color={p.muted} />
                  <Pressable accessibilityRole="button" onPress={() => goBackCrumb(i)} style={st.crumb}><Text style={st.crumbText} numberOfLines={1}>{c.nom}</Text></Pressable>
                </React.Fragment>
              ))}
            </ScrollView>
            {loadingCats ? (
              <View style={{ paddingVertical: 50 }}><ActivityIndicator color={p.accent} /></View>
            ) : (
              <ScrollView style={{ maxHeight: 440 }} showsVerticalScrollIndicator={false}>
                {currentList.length === 0 ? <Text style={st.empty}>Aucune catégorie disponible.</Text> : null}
                {currentList.map((c) => (
                  <Pressable key={c.id} accessibilityRole="button" onPress={() => openChildren(c)} style={st.catRow}>
                    <Text style={st.catLabel}>{c.nom}</Text>
                    {c.is_leaf ? <Ionicons name="checkmark-circle-outline" size={22} color={p.ok} /> : <Ionicons name="chevron-forward" size={20} color={p.muted} />}
                  </Pressable>
                ))}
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
function Chips({ text, p }: { text: string; p: VendorPalette }) {
  const arr = text.split(/[,;|]/).map((x) => x.trim()).filter(Boolean);
  if (!arr.length) return null;
  return (
    <View style={{ flexDirection: "row", flexWrap: "wrap", gap: 8 }}>
      {arr.map((it, i) => (
        <View key={`${it}-${i}`} style={{ paddingHorizontal: 12, height: 34, borderRadius: 17, backgroundColor: p.raised, alignItems: "center", justifyContent: "center" }}>
          <Text style={{ color: p.text, fontSize: 13.5, fontWeight: "700" }}>{it}</Text>
        </View>
      ))}
    </View>
  );
}

function DateTimeFields({ label, value, onChange, p, st }: { label: string; value: string; onChange: (value: string) => void; p: VendorPalette; st: ReturnType<typeof makeStyles> }) {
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
  const cell = (lab: string, key: keyof typeof parts, max: number, wide?: boolean) => (
    <View style={{ flex: wide ? 1.5 : 1, gap: 4 }}>
      <Text style={st.dateLabel}>{lab}</Text>
      <TextInput value={parts[key]} onChangeText={(v) => update(key, v, max)} maxLength={max} keyboardType="number-pad" style={st.dateInput} placeholderTextColor={p.muted} />
    </View>
  );
  return (
    <View style={st.field}>
      <Text style={st.label}>{label}</Text>
      <View style={{ flexDirection: "row", gap: 6 }}>
        {cell("Jour", "day", 2)}
        {cell("Mois", "month", 2)}
        {cell("Année", "year", 4, true)}
        {cell("H", "hour", 2)}
        {cell("Min", "minute", 2)}
      </View>
    </View>
  );
}

function makeStyles(p: VendorPalette) {
  return StyleSheet.create({
    safe: { flex: 1, backgroundColor: p.bg },
    header: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 10, height: 48, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: p.border },
    iconBtn: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center", backgroundColor: p.card },
    headerTitle: { color: p.text, fontSize: 15.5, fontWeight: "900" },
    loading: { flex: 1, alignItems: "center", justifyContent: "center", gap: 10 },
    loadingText: { color: p.muted, fontSize: 13 },
    scroll: { padding: 12, gap: 9 },
    card: { backgroundColor: p.card, borderRadius: 14, padding: 12, gap: 9, borderWidth: 1, borderColor: p.border },
    cardOff: { borderColor: p.danger },
    cardTitle: { color: p.text, fontSize: 14, fontWeight: "900" },
    field: { gap: 4 },
    label: { color: p.text, fontSize: 12, fontWeight: "800" },
    input: { minHeight: 40, borderRadius: 10, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border, paddingHorizontal: 11, color: p.text, fontSize: 13.5 },
    inputMulti: { minHeight: 70, paddingTop: 9 },
    select: { minHeight: 40, borderRadius: 10, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border, paddingHorizontal: 11, paddingVertical: 6, flexDirection: "row", alignItems: "center", gap: 8 },
    selectText: { flex: 1, color: p.text, fontSize: 13.5 },
    twoCols: { flexDirection: "row", gap: 8 },
    chipsRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    chip: { height: 30, paddingHorizontal: 12, borderRadius: 15, borderWidth: 1, borderColor: p.border, backgroundColor: p.bg, alignItems: "center", justifyContent: "center" },
    chipOn: { backgroundColor: p.ink, borderColor: p.ink },
    chipText: { color: p.text, fontSize: 12, fontWeight: "800" },
    chipTextOn: { color: p.onInk },
    discount: { color: p.accent, fontSize: 12, fontWeight: "800" },
    mainTile: { height: 120, borderRadius: 12, overflow: "hidden", backgroundColor: p.bg, borderWidth: 1.5, borderColor: p.border, borderStyle: "dashed", alignItems: "center", justifyContent: "center", gap: 6 },
    tileHint: { color: p.muted, fontSize: 12, fontWeight: "700" },
    tileClear: { position: "absolute", right: 6, top: 6, width: 26, height: 26, borderRadius: 13, backgroundColor: "rgba(10,10,10,0.7)", alignItems: "center", justifyContent: "center" },
    tileTag: { position: "absolute", left: 8, bottom: 8, paddingHorizontal: 8, height: 22, borderRadius: 11, backgroundColor: "rgba(10,10,10,0.7)", alignItems: "center", justifyContent: "center" },
    tileTagText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "800" },
    thumbTile: { width: 58, height: 58, borderRadius: 10, overflow: "hidden", backgroundColor: p.raised },
    thumbAdd: { alignItems: "center", justifyContent: "center", borderWidth: 1.5, borderStyle: "dashed", borderColor: p.border, backgroundColor: p.bg },
    thumbAddText: { color: p.muted, fontSize: 10, fontWeight: "700" },
    thumbClear: { position: "absolute", right: 2, top: 2, width: 20, height: 20, borderRadius: 10, backgroundColor: "rgba(10,10,10,0.7)", alignItems: "center", justifyContent: "center" },
    videoRow: { height: 40, flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 11, borderRadius: 10, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border },
    videoText: { flex: 1, color: p.text, fontSize: 12.5, fontWeight: "700" },
    switchRow: { flexDirection: "row", alignItems: "center", gap: 10, minHeight: 42 },
    switchTitle: { color: p.text, fontSize: 13, fontWeight: "800" },
    switchSub: { color: p.muted, fontSize: 11.5, marginTop: 1, lineHeight: 15 },
    advancedHead: { flexDirection: "row", alignItems: "center", gap: 8, padding: 11, borderRadius: 14, backgroundColor: p.card, borderWidth: 1, borderColor: p.border },
    dateLabel: { color: p.muted, fontSize: 11.5, fontWeight: "700" },
    dateInput: { height: 38, borderRadius: 9, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border, color: p.text, fontSize: 13, textAlign: "center", paddingHorizontal: 4 },
    footer: { paddingHorizontal: 12, paddingTop: 8, paddingBottom: 10, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: p.border, backgroundColor: p.bg },
    cta: { height: 44, borderRadius: 22, backgroundColor: p.accent, alignItems: "center", justifyContent: "center" },
    ctaText: { color: "#FFFFFF", fontSize: 14.5, fontWeight: "900" },
    backdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.55)", justifyContent: "flex-end" },
    sheet: { backgroundColor: p.bg, borderTopLeftRadius: 20, borderTopRightRadius: 20, paddingBottom: 20, maxHeight: "86%" },
    sheetHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", padding: 14 },
    sheetTitle: { color: p.text, fontSize: 15, fontWeight: "900" },
    crumbs: { paddingHorizontal: 14, paddingBottom: 6, alignItems: "center", gap: 6 },
    crumb: { height: 28, paddingHorizontal: 10, borderRadius: 14, backgroundColor: p.card, alignItems: "center", justifyContent: "center" },
    crumbText: { color: p.text, fontSize: 12, fontWeight: "700", maxWidth: 140 },
    catRow: { minHeight: 44, flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 14, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: p.border },
    catLabel: { flex: 1, color: p.text, fontSize: 13.5, fontWeight: "700" },
    empty: { color: p.muted, textAlign: "center", paddingVertical: 26, fontSize: 13 },
    skuBox: { flexDirection: "row", alignItems: "center", gap: 7, minHeight: 40, paddingHorizontal: 11, borderRadius: 10, backgroundColor: p.raised, borderWidth: 1, borderColor: p.border },
    skuText: { flex: 1, color: p.text, fontSize: 13, fontWeight: "800", letterSpacing: 0.5 },
    skuHint: { color: p.muted, fontSize: 11 },
  });
}
