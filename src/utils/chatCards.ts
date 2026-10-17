/**
 * Cartes dans les messages du chat :
 *   [[NP:{…}]] = produit dont le client veut négocier le prix (photo, nom, prix, quantité, variante)
 *   [[NO:{…}]] = réduction accordée par la boutique
 *
 * tbl_messages est en latin1 : un caractère hors latin1 (« ⟦ », emoji…) y devient « ? ». Le marqueur est donc
 * en ASCII et le JSON échappe tout caractère non ASCII (é…), pour que la carte arrive intacte.
 * Les cartes déjà envoyées avec l'ancien marqueur (« ⟦…⟧ », relu « ?…? ») sont toujours reconnues.
 */
export type ProductCard = { id?: number; n?: string; p?: string; i?: string; q?: number; v?: string };
export type OfferCard = { pid?: number; n?: string; old?: string; new?: string; l?: string; h?: number };
export type ChatCard = ({ kind: "product" } & ProductCard) | ({ kind: "offer" } & OfferCard);

function asciiJson(data: unknown): string {
  return JSON.stringify(data).replace(/[\u0080-￿]/g, (c) => "\\u" + c.charCodeAt(0).toString(16).padStart(4, "0"));
}

export function encodeChatCard(kind: "product" | "offer", data: ProductCard | OfferCard): string {
  return `[[${kind === "product" ? "NP" : "NO"}:${asciiJson(data)}]]`;
}

const CARD_RE = /^(?:\[\[|⟦|\?)(NP|NO):(\{[\s\S]*?\})(?:\]\]|⟧|\?)\s*/;

export function parseChatCard(text: string): { card: ChatCard | null; body: string } {
  const m = CARD_RE.exec(text || "");
  if (!m) return { card: null, body: text };
  try {
    const data = JSON.parse(m[2]);
    return { card: { kind: m[1] === "NP" ? "product" : "offer", ...data }, body: text.slice(m[0].length) };
  } catch {
    return { card: null, body: text };
  }
}

/** Aperçu lisible dans la liste des conversations (sans le marqueur technique). */
export function chatPreviewText(text: string): string {
  const { card } = parseChatCard(text);
  if (!card) return text;
  return card.kind === "product" ? `Négociation : ${card.n || "produit"}` : `Réduction accordée : ${card.n || "produit"}`;
}
