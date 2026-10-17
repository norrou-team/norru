/**
 * Client TypeScript du NOURU AI Shopping Assistant.
 * Cible : nouru_/app/api_php/api_ai_assistant.php (proxy PHP securise vers OpenAI + tools NOURU).
 *
 * Le backend conserve la cle OpenAI cote serveur et renvoie une reponse structuree
 * basee sur les tools internes NOURU quand des donnees marketplace sont necessaires.
 */
import { apiGetJson, apiPostJson } from "./http";

export type AssistantStatus = "ok" | "need_clarification" | "no_match" | "error";

/** Agent interne choisi automatiquement par le routeur NOURU AI. */
export type AssistantAgent =
  | "conversation"
  | "shopping"
  | "boutique"
  | "business"
  | "support"
  | "livraison"
  | "paiement"
  | "formation"
  | "technique"
  | "unknown";

/** Nature de la rÃƒÂ©ponse : message conversationnel ou sÃƒÂ©lection de produits. */
export type AssistantType = "message" | "products";

export type AssistantPolicy = {
  intent_first?: boolean;
  uses_catalog?: boolean;
  never_show_products_in_conversation?: boolean;
  never_invent_product_data?: boolean;
  ask_clarification_when_unclear?: boolean;
  rules?: string[];
};

export type AssistantProduct = {
  product_id: number;
  name: string;
  price: number | null;
  old_price: number | null;
  currency?: string;
  stock: number;
  featured_photo: string;
  image_url?: string;
  boutique: string;
  sku: string;
  category: string;
  product_type: string;
  style: string;
  brand: string;
  gender: string;
  quality_score: number;
  rating: number;
  reviews: number;
  sold: number;
  relevance: number;
  short_desc: string;
  composite?: number;
};

export type AssistantIntent = {
  raw_query: string;
  product_type: string | null;
  usage: string[];
  gender: string | null;
  brand: string | null;
  style: string | null;
  priorities: string[];
  budget_min: number | null;
  budget_max: number | null;
  currency: string | null;
  keywords: string[];
  confidence: "low" | "medium" | "high";
};

export type AssistantResult = {
  status: AssistantStatus;
  assistant_name?: string;
  system_prompt_version?: string;
  agent?: AssistantAgent;
  mode?: string;
  mode_description?: string;
  policy?: AssistantPolicy;
  type?: AssistantType;
  answer: string;
  suggestions?: string[];
  intent?: AssistantIntent;
  shortlist?: AssistantProduct[];
  products?: AssistantProduct[];
  best?: AssistantProduct | null;
  budget?: AssistantProduct | null;
  premium?: AssistantProduct | null;
  expert_tip?: string;
  relaxed_budget?: boolean;
  error?: string;
  /** « openai » : grand modèle de langage ; « local » : moteur conversationnel Nourú. */
  engine?: "openai" | "local";
  conversation_key?: string;
};

const BASE = "/nouru_/app/api_php/api_ai_assistant.php";

export type AssistantSystemContext = {
  status: AssistantStatus;
  assistant_name: string;
  system_prompt_version: string;
  system_prompt?: string;
  modes: Record<string, string>;
  core_rules: string[];
  tools: string[];
  error?: string;
};

export type AssistantHistoryTurn = {
  role: "user" | "assistant";
  text: string;
  agent?: AssistantAgent;
};

export type AskAssistantParams = {
  query: string;
  topK?: number;
  budgetMax?: number | null;
  budgetMin?: number | null;
  history?: AssistantHistoryTurn[];
  /** Identifie la conversation côté serveur (mémoire du fil : « moins cher », « le premier »…). */
  conversationKey?: string;
  /** Session de l'app : sans elle, le serveur ne peut pas relier les messages d'une même conversation. */
  sessionId?: string | null;
  /** Devise d'affichage du client : les prix écrits dans la réponse sont les mêmes que sur les cartes. */
  displayCurrency?: string;
};

/**
 * Interroge le conseiller d'achat NOURU.
 * Ne lève jamais : renvoie toujours un AssistantResult exploitable par l'UI.
 */
export async function askAssistant(params: AskAssistantParams): Promise<AssistantResult> {
  const q = (params.query || "").trim();
  if (!q) {
    return { status: "error", answer: "Veuillez saisir une demande.", error: "empty_query" };
  }

  const res = await apiPostJson<AssistantResult>(
    BASE,
    {
      q,
      top_k: params.topK ?? 24,
      budget_max: params.budgetMax ?? null,
      budget_min: params.budgetMin ?? null,
      history: params.history && params.history.length ? params.history : null,
      conversation_key: params.conversationKey ?? null,
      display_currency: params.displayCurrency ?? null,
    },
    { timeoutMs: 95000, sessionId: params.sessionId ?? undefined }
  );

  if (!res.ok) {
    return {
      status: "error",
      answer: "Je n'arrive pas à joindre le serveur pour le moment. Vérifiez votre connexion et réessayez dans un instant.",
      error: res.error,
    };
  }

  const data = res.data;
  if (!data || typeof data !== "object" || !data.status) {
    return {
      status: "error",
      answer: "Je n'ai pas compris la réponse du serveur. Réessayez dans un instant.",
      error: "invalid_response",
    };
  }
  return data;
}

export async function getAssistantSystem(): Promise<AssistantSystemContext> {
  const res = await apiGetJson<AssistantSystemContext>(`${BASE}?mode=system`, {
    timeoutMs: 25000,
  });

  if (!res.ok || !res.data || typeof res.data !== "object") {
    return {
      status: "error",
      assistant_name: "NOURU AI",
      system_prompt_version: "unknown",
      modes: {},
      core_rules: [],
      tools: [],
      error: res.ok ? "invalid_response" : res.error,
    };
  }

  return res.data;
}
