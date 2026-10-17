import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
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
  Text,
  TextInput,
  View,
} from "react-native";
import * as ImagePicker from "expo-image-picker";
import { ResizeMode, Video } from "expo-av";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { apiGetJson, apiPostJson, apiPostMultipart } from "../../api/http";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";

/**
 * Avis produit : un avis par client (modifiable / supprimable), photos & vidéos,
 * votes « utile / pas utile », réservé aux achats vérifiés et réceptionnés.
 */

const REVIEWS_PATH = "/nouru_/app/api_php/api_reviews.php";
const MAX_MEDIA = 5;

type Media = { path: string; url: string; type: "image" | "video" };
type Review = {
  id: number;
  name: string;
  avatar_url?: string | null;
  rating: number;
  comment: string;
  date: string;
  media: Media[];
  likes: number;
  dislikes: number;
  user_vote: "like" | "dislike" | null;
  is_mine: boolean;
};
type ListResponse = {
  success?: boolean;
  error?: string;
  summary?: { count: number; average: number; distribution: Record<string, number>; with_media: number };
  reviews?: Review[];
  my_review?: Review | null;
  can_review?: boolean;
  review_hint?: string;
};
type LocalMedia = { uri: string; type: "image" | "video"; name: string; mime: string };

const LABELS = ["", "Décevant", "Moyen", "Correct", "Très bien", "Excellent"];

function shortDate(value: string) {
  const d = new Date(String(value).replace(" ", "T"));
  return isNaN(d.getTime()) ? value : d.toLocaleDateString("fr-FR", { day: "numeric", month: "short", year: "numeric" });
}

export function ProductReviews({ productId }: { productId: number }) {
  const { sessionId, user } = useAuth();
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  const insets = useSafeAreaInsets();

  const [data, setData] = useState<ListResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [showAll, setShowAll] = useState(false);
  const [editorOpen, setEditorOpen] = useState(false);
  const [rating, setRating] = useState(0);
  const [comment, setComment] = useState("");
  const [keep, setKeep] = useState<Media[]>([]);
  const [added, setAdded] = useState<LocalMedia[]>([]);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [viewer, setViewer] = useState<Media | null>(null);
  const [voteBusy, setVoteBusy] = useState<number | null>(null);

  const load = useCallback(async () => {
    if (productId <= 0) return;
    const res = await apiGetJson<ListResponse>(`${REVIEWS_PATH}?action=list&product_id=${productId}&limit=50`, { sessionId, timeoutMs: 10000 });
    setLoading(false);
    if (res.ok && res.data?.success) setData(res.data);
  }, [productId, sessionId]);

  useEffect(() => { void load(); }, [load]);

  const mine = data?.my_review ?? null;
  const others = (data?.reviews ?? []).filter((r) => !r.is_mine);
  const visible = showAll ? others : others.slice(0, 3);
  const summary = data?.summary;

  const openEditor = () => {
    setError(null);
    setRating(mine?.rating ?? 0);
    setComment(mine?.comment ?? "");
    setKeep(mine?.media ?? []);
    setAdded([]);
    setEditorOpen(true);
  };

  const pickMedia = async () => {
    const remaining = MAX_MEDIA - keep.length - added.length;
    if (remaining <= 0) {
      setError(`${MAX_MEDIA} photos ou vidéos maximum.`);
      return;
    }
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      setError("Autorisez l'accès à vos photos pour en ajouter.");
      return;
    }
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ["images", "videos"],
      allowsMultipleSelection: true,
      selectionLimit: remaining,
      quality: 0.8,
      videoMaxDuration: 60,
    });
    if (result.canceled) return;
    const next = (result.assets ?? []).slice(0, remaining).map((a, i) => {
      const isVideo = a.type === "video";
      const ext = isVideo ? "mp4" : "jpg";
      return { uri: a.uri, type: isVideo ? ("video" as const) : ("image" as const), name: a.fileName || `avis_${Date.now()}_${i}.${ext}`, mime: a.mimeType || (isVideo ? "video/mp4" : "image/jpeg") };
    });
    setAdded((prev) => [...prev, ...next]);
  };

  const save = async () => {
    if (rating < 1) {
      setError("Choisissez une note de 1 à 5 étoiles.");
      return;
    }
    setSaving(true);
    setError(null);
    const form = new FormData();
    form.append("action", "save");
    form.append("product_id", String(productId));
    form.append("rating", String(rating));
    form.append("comment", comment.trim());
    form.append("keep", JSON.stringify(keep.map((m) => m.path)));
    added.forEach((m) => form.append("media[]", { uri: m.uri, name: m.name, type: m.mime } as any));
    const res = await apiPostMultipart<{ success?: boolean; error?: string }>(REVIEWS_PATH, form, { sessionId, timeoutMs: 90000 });
    setSaving(false);
    if (res.ok && res.data?.success) {
      setEditorOpen(false);
      await load();
    } else {
      setError((res.ok ? res.data?.error : res.error) || "Avis non enregistré.");
    }
  };

  const remove = () => {
    if (!mine) return;
    Alert.alert("Supprimer mon avis", "Votre avis, ses photos et ses vidéos seront supprimés définitivement.", [
      { text: "Annuler", style: "cancel" },
      {
        text: "Supprimer",
        style: "destructive",
        onPress: async () => {
          const res = await apiPostJson<{ success?: boolean; error?: string }>(REVIEWS_PATH, { action: "delete", rt_id: mine.id }, { sessionId, timeoutMs: 10000 });
          if (res.ok && res.data?.success) await load();
          else Alert.alert("Suppression impossible", (res.ok ? res.data?.error : res.error) || "Réessayez.");
        },
      },
    ]);
  };

  const vote = async (review: Review, type: "like" | "dislike") => {
    if (!user) {
      Alert.alert("Connexion requise", "Connectez-vous pour réagir aux avis.");
      return;
    }
    if (voteBusy) return;
    setVoteBusy(review.id);
    const res = await apiPostJson<{ success?: boolean; error?: string; likes?: number; dislikes?: number; user_vote?: Review["user_vote"] }>(
      REVIEWS_PATH,
      { action: "vote", rt_id: review.id, vote_type: type },
      { sessionId, timeoutMs: 8000 }
    );
    setVoteBusy(null);
    if (res.ok && res.data?.success) {
      setData((prev) => prev ? {
        ...prev,
        reviews: (prev.reviews ?? []).map((r) => (r.id === review.id ? { ...r, likes: res.data.likes ?? r.likes, dislikes: res.data.dislikes ?? r.dislikes, user_vote: res.data.user_vote ?? null } : r)),
      } : prev);
    } else if (res.ok && res.data?.error) {
      Alert.alert("Avis", res.data.error);
    }
  };

  const renderReview = (r: Review, isMine = false) => (
    <View key={r.id} style={[s.review, isMine && s.reviewMine]}>
      <View style={s.head}>
        <View style={s.avatar}>
          {r.avatar_url ? <Image source={{ uri: r.avatar_url }} style={StyleSheet.absoluteFillObject} /> : <Text style={s.avatarTxt}>{(r.name || "C").charAt(0).toUpperCase()}</Text>}
        </View>
        <View style={{ flex: 1, gap: 2 }}>
          <View style={s.nameRow}>
            <Text style={s.name} numberOfLines={1}>{isMine ? "Mon avis" : r.name}</Text>
            <Text style={s.verified}>Achat vérifié</Text>
          </View>
          <View style={s.nameRow}>
            <Text style={s.stars}>{"★".repeat(r.rating)}<Text style={s.starsOff}>{"★".repeat(5 - r.rating)}</Text></Text>
            <Text style={s.date}>{shortDate(r.date)}</Text>
          </View>
        </View>
      </View>
      {r.comment ? <Text style={s.comment}>{r.comment}</Text> : null}
      {r.media.length ? (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
          {r.media.map((m, i) => (
            <Pressable key={`${m.path}-${i}`} accessibilityRole="button" accessibilityLabel={m.type === "video" ? "Lire la vidéo" : "Voir la photo"} onPress={() => setViewer(m)} style={s.thumb}>
              {m.type === "image" ? (
                <Image source={{ uri: m.url }} style={StyleSheet.absoluteFillObject} />
              ) : (
                <View style={s.videoThumb}><Ionicons name="play" size={22} color="#FFFFFF" /></View>
              )}
            </Pressable>
          ))}
        </ScrollView>
      ) : null}
      <View style={s.actions}>
        {isMine ? (
          <>
            <Pressable accessibilityRole="button" onPress={openEditor} style={s.actionBtn}><Text style={s.actionTxt}>Modifier</Text></Pressable>
            <Pressable accessibilityRole="button" onPress={remove} style={s.actionBtn}><Text style={[s.actionTxt, { color: "#B91C1C" }]}>Supprimer</Text></Pressable>
            <Text style={s.voteInfo}>{`${r.likes} personne${r.likes > 1 ? "s" : ""} trouve${r.likes > 1 ? "nt" : ""} cet avis utile`}</Text>
          </>
        ) : (
          <>
            <Text style={s.voteLabel}>Utile ?</Text>
            <Pressable accessibilityRole="button" accessibilityState={{ selected: r.user_vote === "like" }} disabled={voteBusy === r.id} onPress={() => void vote(r, "like")} style={[s.voteBtn, r.user_vote === "like" && s.voteBtnOn]}>
              <Ionicons name={r.user_vote === "like" ? "thumbs-up" : "thumbs-up-outline"} size={15} color={r.user_vote === "like" ? s._onInk : s._text} />
              <Text style={[s.voteTxt, r.user_vote === "like" && { color: s._onInk }]}>{r.likes}</Text>
            </Pressable>
            <Pressable accessibilityRole="button" accessibilityState={{ selected: r.user_vote === "dislike" }} disabled={voteBusy === r.id} onPress={() => void vote(r, "dislike")} style={[s.voteBtn, r.user_vote === "dislike" && s.voteBtnOn]}>
              <Ionicons name={r.user_vote === "dislike" ? "thumbs-down" : "thumbs-down-outline"} size={15} color={r.user_vote === "dislike" ? s._onInk : s._text} />
              <Text style={[s.voteTxt, r.user_vote === "dislike" && { color: s._onInk }]}>{r.dislikes}</Text>
            </Pressable>
          </>
        )}
      </View>
    </View>
  );

  return (
    <View style={{ gap: 14 }}>
      <View style={s.titleRow}>
        <Text style={s.title}>Avis clients</Text>
        {summary?.count ? <Text style={s.muted}>{`${summary.count} avis vérifiés`}</Text> : null}
      </View>

      {loading ? <ActivityIndicator color={s._text} /> : null}

      {summary && summary.count > 0 ? (
        <View style={s.summary}>
          <View style={s.scoreBox}>
            <Text style={s.score}>{summary.average.toFixed(1)}</Text>
            <Text style={s.stars}>{"★".repeat(Math.round(summary.average))}<Text style={s.starsOff}>{"★".repeat(5 - Math.round(summary.average))}</Text></Text>
            <Text style={s.muted}>sur 5</Text>
          </View>
          <View style={{ flex: 1, gap: 5 }}>
            {[5, 4, 3, 2, 1].map((st) => {
              const n = Number(summary.distribution?.[st] ?? 0);
              const ratio = summary.count ? n / summary.count : 0;
              return (
                <View key={st} style={s.barRow}>
                  <Text style={s.barLbl}>{st}</Text>
                  <View style={s.barTrack}><View style={[s.barFill, { width: `${Math.round(ratio * 100)}%` }]} /></View>
                  <Text style={s.barNum}>{n}</Text>
                </View>
              );
            })}
          </View>
        </View>
      ) : !loading ? (
        <Text style={s.muted}>Pas encore d'avis. Les clients ayant reçu ce produit peuvent partager leur expérience.</Text>
      ) : null}

      {/* Mon avis / écrire */}
      {mine ? renderReview(mine, true) : data?.can_review ? (
        <Pressable accessibilityRole="button" onPress={openEditor} style={s.writeBtn}>
          <Text style={s.writeTxt}>Écrire mon avis</Text>
        </Pressable>
      ) : data?.review_hint ? (
        <Text style={s.hint}>{data.review_hint}</Text>
      ) : null}

      {visible.map((r) => renderReview(r))}
      {others.length > 3 ? (
        <Pressable accessibilityRole="button" onPress={() => setShowAll((v) => !v)} style={s.moreBtn}>
          <Text style={s.moreTxt}>{showAll ? "Réduire" : `Voir les ${others.length} avis`}</Text>
        </Pressable>
      ) : null}

      {/* Éditeur */}
      <Modal visible={editorOpen} animationType="slide" transparent statusBarTranslucent navigationBarTranslucent onRequestClose={() => setEditorOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === "ios" ? "padding" : undefined} style={s.backdrop}>
          <View style={[s.sheet, { paddingBottom: insets.bottom + 14 }]}>
            <View style={s.sheetHandle} />
            <View style={s.titleRow}>
              <Text style={s.title}>{mine ? "Modifier mon avis" : "Mon avis"}</Text>
              <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={() => setEditorOpen(false)} hitSlop={8}>
                <Ionicons name="close" size={22} color={s._text} />
              </Pressable>
            </View>
            <ScrollView contentContainerStyle={{ gap: 14 }} keyboardShouldPersistTaps="handled">
              <View style={s.starPick}>
                {[1, 2, 3, 4, 5].map((n) => (
                  <Pressable key={n} accessibilityRole="button" accessibilityLabel={`${n} étoile${n > 1 ? "s" : ""}`} onPress={() => setRating(n)} hitSlop={4}>
                    <Text style={[s.bigStar, n <= rating && s.bigStarOn]}>★</Text>
                  </Pressable>
                ))}
                <Text style={s.muted}>{LABELS[rating]}</Text>
              </View>
              <TextInput
                value={comment}
                onChangeText={setComment}
                placeholder="Qualité, taille, conformité, délai de livraison…"
                placeholderTextColor={s._muted}
                style={s.input}
                multiline
                maxLength={1500}
              />
              <View style={{ gap: 8 }}>
                <Text style={s.label}>{`Photos et vidéos (${keep.length + added.length}/${MAX_MEDIA})`}</Text>
                <View style={s.mediaGrid}>
                  {keep.map((m) => (
                    <View key={m.path} style={s.mediaCell}>
                      {m.type === "image" ? <Image source={{ uri: m.url }} style={StyleSheet.absoluteFillObject} /> : <View style={s.videoThumb}><Ionicons name="videocam" size={20} color="#FFFFFF" /></View>}
                      <Pressable accessibilityRole="button" accessibilityLabel="Retirer" onPress={() => setKeep((k) => k.filter((x) => x.path !== m.path))} style={s.mediaRemove}><Ionicons name="close" size={14} color="#FFFFFF" /></Pressable>
                    </View>
                  ))}
                  {added.map((m) => (
                    <View key={m.uri} style={s.mediaCell}>
                      {m.type === "image" ? <Image source={{ uri: m.uri }} style={StyleSheet.absoluteFillObject} /> : <View style={s.videoThumb}><Ionicons name="videocam" size={20} color="#FFFFFF" /></View>}
                      <Pressable accessibilityRole="button" accessibilityLabel="Retirer" onPress={() => setAdded((a) => a.filter((x) => x.uri !== m.uri))} style={s.mediaRemove}><Ionicons name="close" size={14} color="#FFFFFF" /></Pressable>
                    </View>
                  ))}
                  {keep.length + added.length < MAX_MEDIA ? (
                    <Pressable accessibilityRole="button" onPress={() => void pickMedia()} style={[s.mediaCell, s.mediaAdd]}>
                      <Ionicons name="add" size={24} color={s._text} />
                      <Text style={s.mediaAddTxt}>Ajouter</Text>
                    </Pressable>
                  ) : null}
                </View>
                <Text style={s.muted}>Photos JPG/PNG (8 Mo max) ou vidéos MP4 (30 Mo, 60 s max).</Text>
              </View>
              {error ? <Text style={s.error}>{error}</Text> : null}
              <Pressable accessibilityRole="button" disabled={saving} onPress={() => void save()} style={s.writeBtn}>
                {saving ? <ActivityIndicator color={s._onInk} /> : <Text style={s.writeTxt}>{mine ? "Enregistrer les modifications" : "Publier mon avis"}</Text>}
              </Pressable>
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Visionneuse */}
      <Modal visible={!!viewer} animationType="fade" transparent statusBarTranslucent onRequestClose={() => setViewer(null)}>
        <View style={s.viewer}>
          <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={() => setViewer(null)} style={[s.viewerClose, { top: insets.top + 10 }]}>
            <Ionicons name="close" size={24} color="#FFFFFF" />
          </Pressable>
          {viewer?.type === "image" ? (
            <Image source={{ uri: viewer.url }} style={s.viewerMedia} resizeMode="contain" />
          ) : viewer ? (
            <Video source={{ uri: viewer.url }} style={s.viewerMedia} useNativeControls shouldPlay resizeMode={ResizeMode.CONTAIN} />
          ) : null}
        </View>
      </Modal>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const card = isDark ? "#181818" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.09)" : "#E5E3DE";
  const surface = isDark ? "rgba(255,255,255,0.05)" : "#F1F0ED";
  const text = isDark ? "#F5F5F4" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#6B6B6B";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  return {
    _text: text,
    _muted: muted,
    _onInk: onInk,
    ...StyleSheet.create({
      titleRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 10 },
      title: { color: text, fontSize: 16, fontWeight: "900" },
      muted: { color: muted, fontSize: 12.5 },
      hint: { color: muted, fontSize: 12.5, backgroundColor: surface, padding: 12, borderRadius: 12, lineHeight: 18 },
      summary: { flexDirection: "row", gap: 16, alignItems: "center" },
      scoreBox: { alignItems: "center", gap: 2, minWidth: 80 },
      score: { color: text, fontSize: 34, fontWeight: "900", letterSpacing: -1 },
      stars: { color: "#C8441A", fontSize: 13, letterSpacing: 1 },
      starsOff: { color: isDark ? "rgba(255,255,255,0.18)" : "#D6D3CC" },
      barRow: { flexDirection: "row", alignItems: "center", gap: 8 },
      barLbl: { color: muted, fontSize: 12, width: 10 },
      barTrack: { flex: 1, height: 6, borderRadius: 3, backgroundColor: surface, overflow: "hidden" },
      barFill: { height: 6, borderRadius: 3, backgroundColor: text },
      barNum: { color: muted, fontSize: 11.5, minWidth: 18, textAlign: "right" },
      review: { gap: 10, paddingTop: 14, borderTopWidth: 1, borderTopColor: border },
      reviewMine: { borderTopWidth: 0, padding: 14, borderRadius: 16, backgroundColor: surface },
      head: { flexDirection: "row", alignItems: "center", gap: 10 },
      avatar: { width: 38, height: 38, borderRadius: 19, backgroundColor: surface, overflow: "hidden", alignItems: "center", justifyContent: "center" },
      avatarTxt: { color: text, fontSize: 15, fontWeight: "900" },
      nameRow: { flexDirection: "row", alignItems: "center", gap: 8 },
      name: { color: text, fontSize: 13.5, fontWeight: "800", flexShrink: 1 },
      verified: { color: "#15803D", fontSize: 11, fontWeight: "800" },
      date: { color: muted, fontSize: 11.5 },
      comment: { color: text, fontSize: 13.5, lineHeight: 20 },
      thumb: { width: 76, height: 76, borderRadius: 12, overflow: "hidden", backgroundColor: surface },
      videoThumb: { ...StyleSheet.absoluteFillObject, backgroundColor: "#141414", alignItems: "center", justifyContent: "center" },
      actions: { flexDirection: "row", alignItems: "center", gap: 8, flexWrap: "wrap" },
      actionBtn: { height: 32, paddingHorizontal: 12, borderRadius: 16, borderWidth: 1, borderColor: border, justifyContent: "center", backgroundColor: card },
      actionTxt: { color: text, fontSize: 12.5, fontWeight: "800" },
      voteInfo: { color: muted, fontSize: 11.5, flexBasis: "100%" },
      voteLabel: { color: muted, fontSize: 12 },
      voteBtn: { flexDirection: "row", alignItems: "center", gap: 6, height: 32, paddingHorizontal: 12, borderRadius: 16, borderWidth: 1, borderColor: border },
      voteBtnOn: { backgroundColor: text, borderColor: text },
      voteTxt: { color: text, fontSize: 12.5, fontWeight: "800" },
      writeBtn: { height: 48, borderRadius: 14, backgroundColor: text, alignItems: "center", justifyContent: "center" },
      writeTxt: { color: onInk, fontSize: 14.5, fontWeight: "900" },
      moreBtn: { height: 42, borderRadius: 12, borderWidth: 1, borderColor: border, alignItems: "center", justifyContent: "center" },
      moreTxt: { color: text, fontSize: 13.5, fontWeight: "800" },
      backdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.45)", justifyContent: "flex-end" },
      sheet: { backgroundColor: card, borderTopLeftRadius: 22, borderTopRightRadius: 22, paddingHorizontal: 16, paddingTop: 10, gap: 12, maxHeight: "92%" },
      sheetHandle: { width: 40, height: 4, borderRadius: 2, backgroundColor: border, alignSelf: "center" },
      starPick: { flexDirection: "row", alignItems: "center", gap: 6 },
      bigStar: { fontSize: 34, color: isDark ? "rgba(255,255,255,0.18)" : "#D6D3CC" },
      bigStarOn: { color: "#C8441A" },
      input: { minHeight: 100, textAlignVertical: "top", borderRadius: 14, backgroundColor: surface, color: text, fontSize: 14, padding: 12 },
      label: { color: text, fontSize: 13.5, fontWeight: "800" },
      mediaGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
      mediaCell: { width: 72, height: 72, borderRadius: 12, overflow: "hidden", backgroundColor: surface },
      mediaRemove: { position: "absolute", top: 4, right: 4, width: 22, height: 22, borderRadius: 11, backgroundColor: "rgba(0,0,0,0.6)", alignItems: "center", justifyContent: "center" },
      mediaAdd: { alignItems: "center", justifyContent: "center", borderWidth: 1, borderStyle: "dashed", borderColor: border },
      mediaAddTxt: { color: text, fontSize: 11, fontWeight: "700" },
      error: { color: "#B91C1C", fontSize: 13, fontWeight: "700" },
      viewer: { flex: 1, backgroundColor: "#000000", alignItems: "center", justifyContent: "center" },
      viewerClose: { position: "absolute", right: 16, zIndex: 2, width: 44, height: 44, borderRadius: 22, backgroundColor: "rgba(255,255,255,0.15)", alignItems: "center", justifyContent: "center" },
      viewerMedia: { width: "100%", height: "80%" },
    }),
  };
}
