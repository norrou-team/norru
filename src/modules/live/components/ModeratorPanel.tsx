import React, { useCallback, useEffect, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Modal, Pressable, ScrollView, StyleSheet, Text, View } from "react-native";

import { apiGetJson } from "../../../api/http";
import { moderateLiveComment, type LiveCommerceComment } from "../../../api/liveCommerce";

const PATH = "/nouru_/app/api_php/api_live_commerce.php";

type Reported = { id: string; user_id: number; user: string; message: string; hidden: boolean; reports: number; reasons: string; created_at: string };
type Queue = { role?: string; reported: Reported[]; recent: LiveCommerceComment[]; banned: Array<{ user_id: number; user: string }> };

/**
 * Panneau du modérateur (et du vendeur) : ce qui demande une action d'abord (messages signalés, masqués
 * automatiquement à 3 signalements), puis les messages récents et les personnes exclues.
 * Rafraîchi toutes les 5 s tant qu'il est ouvert.
 */
export default function ModeratorPanel({ visible, liveId, sessionId, onClose, onChanged, onToast }: {
  visible: boolean;
  liveId: number;
  sessionId?: string | null;
  onClose: () => void;
  onChanged?: (comments?: LiveCommerceComment[]) => void;
  onToast?: (text: string) => void;
}) {
  const [queue, setQueue] = useState<Queue | null>(null);
  const [tab, setTab] = useState<"todo" | "recent" | "banned">("todo");
  const [busy, setBusy] = useState<string | null>(null);

  const load = useCallback(async () => {
    const res = await apiGetJson<{ success?: boolean } & Queue>(`${PATH}?action=moderation_queue&live_id=${liveId}`, { sessionId, timeoutMs: 8000 });
    if (res.ok && res.data?.success) setQueue({ reported: res.data.reported ?? [], recent: res.data.recent ?? [], banned: res.data.banned ?? [], role: res.data.role });
  }, [liveId, sessionId]);

  useEffect(() => {
    if (!visible) return;
    void load();
    const t = setInterval(() => void load(), 5000);
    return () => clearInterval(t);
  }, [visible, load]);

  const act = async (key: string, action: Parameters<typeof moderateLiveComment>[1], target: { comment_id?: string | number; target_user_id?: number }, done: string) => {
    setBusy(key);
    const res = await moderateLiveComment(liveId, action, target, { sessionId, timeoutMs: 8000 });
    setBusy(null);
    if (res.ok && res.data.success) { onToast?.(done); onChanged?.(res.data.comments); void load(); }
    else onToast?.(res.ok && res.data.error === "cannot_moderate_target" ? "Action impossible sur cette personne" : "Action impossible pour le moment");
  };

  const todo = queue?.reported ?? [];
  return (
    <Modal hardwareAccelerated visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <View style={st.backdrop}>
        <Pressable style={{ flex: 1 }} onPress={onClose} />
        <View style={st.sheet}>
          <View style={st.handle} />
          <View style={st.head}>
            <View style={st.shield}><Ionicons name="shield-checkmark" size={16} color="#FFFFFF" /></View>
            <View style={{ flex: 1 }}>
              <Text style={st.title}>Modération du live</Text>
              <Text style={st.sub}>{queue?.role === "owner" ? "Vous êtes le vendeur" : "Vous êtes modérateur : gardez le chat agréable"}</Text>
            </View>
            <Pressable accessibilityRole="button" onPress={onClose} style={st.close}><Ionicons name="close" size={16} color="#FFFFFF" /></Pressable>
          </View>

          <View style={st.tabs}>
            {([["todo", `À traiter${todo.length ? ` (${todo.length})` : ""}`], ["recent", "Messages"], ["banned", `Exclus${queue?.banned.length ? ` (${queue.banned.length})` : ""}`]] as const).map(([k, label]) => (
              <Pressable key={k} accessibilityRole="button" onPress={() => setTab(k)} style={[st.tab, tab === k && st.tabOn]}>
                <Text style={[st.tabText, tab === k && st.tabTextOn]}>{label}</Text>
                {k === "todo" && todo.length > 0 && tab !== "todo" ? <View style={st.dot} /> : null}
              </Pressable>
            ))}
          </View>

          {!queue ? <ActivityIndicator color="#FFFFFF" style={{ marginVertical: 30 }} /> : (
            <ScrollView style={{ maxHeight: 420 }} contentContainerStyle={{ gap: 8, paddingBottom: 10 }}>
              {tab === "todo" ? (
                todo.length === 0 ? <Empty text="Rien à traiter : aucun message signalé." /> : todo.map((r) => (
                  <View key={r.id} style={[st.card, st.cardHot]}>
                    <View style={st.row}>
                      <Text style={st.user}>{r.user}</Text>
                      <Text style={st.badge}>{`${r.reports} signalement${r.reports > 1 ? "s" : ""}`}</Text>
                      {r.hidden ? <Text style={st.hidden}>masqué</Text> : null}
                    </View>
                    <Text style={st.msg}>{r.message}</Text>
                    {r.reasons ? <Text style={st.sub}>{`Motif : ${r.reasons}`}</Text> : null}
                    <View style={st.actions}>
                      <Btn label="Supprimer" danger busy={busy === `d${r.id}`} onPress={() => void act(`d${r.id}`, "delete_message", { comment_id: r.id }, "Message supprimé")} />
                      {r.user_id ? <Btn label="Exclure" danger busy={busy === `b${r.id}`} onPress={() => void act(`b${r.id}`, "ban", { comment_id: r.id, target_user_id: r.user_id }, `${r.user} est exclu du live`)} /> : null}
                      <Btn label={r.hidden ? "Remettre" : "Ignorer"} busy={busy === `r${r.id}`} onPress={() => void act(`r${r.id}`, "restore_message", { comment_id: r.id }, "Message conservé")} />
                    </View>
                  </View>
                ))
              ) : null}

              {tab === "recent" ? (
                queue.recent.length === 0 ? <Empty text="Aucun message pour le moment." /> : queue.recent.slice().reverse().map((c) => (
                  <View key={c.id} style={st.card}>
                    <View style={st.row}>
                      <Text style={st.user}>{c.user}</Text>
                      {c.role && c.role !== "Client" ? <Text style={st.role}>{c.role === "Moderateur" ? "Modérateur" : c.role}</Text> : null}
                    </View>
                    <Text style={st.msg}>{c.message}</Text>
                    {c.role === "Client" ? (
                      <View style={st.actions}>
                        <Btn label="Supprimer" danger busy={busy === `d${c.id}`} onPress={() => void act(`d${c.id}`, "delete_message", { comment_id: c.id }, "Message supprimé")} />
                        {c.user_id ? <Btn label="Exclure" danger busy={busy === `b${c.id}`} onPress={() => void act(`b${c.id}`, "ban", { comment_id: c.id, target_user_id: c.user_id }, `${c.user} est exclu du live`)} /> : null}
                        <Btn label="Épingler" busy={busy === `p${c.id}`} onPress={() => void act(`p${c.id}`, "pin_comment", { comment_id: c.id }, "Commentaire épinglé")} />
                      </View>
                    ) : null}
                  </View>
                ))
              ) : null}

              {tab === "banned" ? (
                queue.banned.length === 0 ? <Empty text="Personne n'est exclu." /> : queue.banned.map((b) => (
                  <View key={b.user_id} style={[st.card, st.row]}>
                    <Text style={[st.user, { flex: 1 }]}>{b.user}</Text>
                    <Btn label="Réintégrer" busy={busy === `u${b.user_id}`} onPress={() => void act(`u${b.user_id}`, "unban", { target_user_id: b.user_id }, `${b.user} peut de nouveau commenter`)} />
                  </View>
                ))
              ) : null}
            </ScrollView>
          )}
        </View>
      </View>
    </Modal>
  );
}

function Btn({ label, danger, busy, onPress }: { label: string; danger?: boolean; busy?: boolean; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="button" disabled={busy} onPress={onPress} style={[st.btn, danger && st.btnDanger]}>
      {busy ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Text style={st.btnText}>{label}</Text>}
    </Pressable>
  );
}

function Empty({ text }: { text: string }) {
  return <View style={st.empty}><Ionicons name="checkmark-circle-outline" size={22} color="rgba(255,255,255,0.5)" /><Text style={st.sub}>{text}</Text></View>;
}

const st = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.5)" },
  sheet: { backgroundColor: "#121212", borderTopLeftRadius: 20, borderTopRightRadius: 20, padding: 14, paddingBottom: 28, gap: 10 },
  handle: { alignSelf: "center", width: 38, height: 4, borderRadius: 2, backgroundColor: "rgba(255,255,255,0.2)" },
  head: { flexDirection: "row", alignItems: "center", gap: 10 },
  shield: { width: 34, height: 34, borderRadius: 17, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  title: { color: "#FFFFFF", fontSize: 15.5, fontWeight: "900" },
  sub: { color: "rgba(255,255,255,0.6)", fontSize: 11.5 },
  close: { width: 30, height: 30, borderRadius: 15, backgroundColor: "rgba(255,255,255,0.12)", alignItems: "center", justifyContent: "center" },
  tabs: { flexDirection: "row", backgroundColor: "rgba(255,255,255,0.08)", borderRadius: 11, padding: 3 },
  tab: { flex: 1, height: 32, borderRadius: 8, alignItems: "center", justifyContent: "center", flexDirection: "row", gap: 5 },
  tabOn: { backgroundColor: "#FFFFFF" },
  tabText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  tabTextOn: { color: "#141414" },
  dot: { width: 7, height: 7, borderRadius: 4, backgroundColor: "#C8441A" },
  card: { backgroundColor: "rgba(255,255,255,0.06)", borderRadius: 12, padding: 10, gap: 5 },
  cardHot: { borderWidth: 1, borderColor: "rgba(200,68,26,0.6)" },
  row: { flexDirection: "row", alignItems: "center", gap: 8 },
  user: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },
  role: { color: "#FDBA9B", fontSize: 10.5, fontWeight: "900" },
  badge: { color: "#FFFFFF", backgroundColor: "#C8441A", fontSize: 10, fontWeight: "900", paddingHorizontal: 6, paddingVertical: 1, borderRadius: 6, overflow: "hidden" },
  hidden: { color: "rgba(255,255,255,0.6)", fontSize: 10.5, fontStyle: "italic" },
  msg: { color: "#FFFFFF", fontSize: 13.5, lineHeight: 19 },
  actions: { flexDirection: "row", gap: 6, marginTop: 2 },
  btn: { height: 30, paddingHorizontal: 12, borderRadius: 15, backgroundColor: "rgba(255,255,255,0.14)", alignItems: "center", justifyContent: "center" },
  btnDanger: { backgroundColor: "rgba(185,28,28,0.75)" },
  btnText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  empty: { alignItems: "center", gap: 6, paddingVertical: 26 },
});
