import type { LiveCommerceComment } from "../../api/liveCommerce";
import type { LiveChatMessage } from "./components/LiveChatPanel";

const ACCENT = "#C8441A";

// Messages produits par le système du live (arrivée, panier, achat, intervention…) : lignes discrètes, sans avatar.
const SYSTEM_RE = /^(a (rejoint|aime|ajoute|partage|cree|vote)|le fournisseur a|flash drop|effet live|moderation ia|vient d'acheter|suit maintenant|demande a intervenir|est en attente|intervention)/i;

export function liveCommentToChat(c: LiveCommerceComment): LiveChatMessage {
  const user = c.user || "Client";
  let text = String(c.message || "");
  // Les anciens messages du système répètent le nom en début de phrase : on ne l'affiche qu'une fois.
  const startsWithName = user.length > 1 && text.toLowerCase().startsWith(`${user.toLowerCase()} `);
  if (startsWithName) text = text.slice(user.length + 1);
  const system = (startsWithName || SYSTEM_RE.test(text)) && text.length < 140;
  const seller = c.role === "Fournisseur" || c.badge === "Fournisseur";
  return {
    id: c.id,
    userId: c.user_id,
    user,
    text,
    avatarColor: ACCENT,
    avatarUrl: c.avatar_url || undefined,
    badge: system ? undefined : seller ? "Vendeur" : c.badge === "Client" || c.role === "Client" ? undefined : c.badge || c.role,
    system,
  };
}
