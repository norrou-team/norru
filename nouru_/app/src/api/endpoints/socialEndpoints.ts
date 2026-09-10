import type { EndpointGroup } from "./types";

export const socialEndpoints: EndpointGroup = {
  followBoutique: {
    name: "followBoutique",
    path: "/nouru_/app/api_php/api_follow_boutique.php",
    method: "POST",
    requiresSession: true,
    description: "Suivre / Ne plus suivre une boutique (notification fournisseur)",
  },
  chatSendMessage: {
    name: "chatSendMessage",
    path: "/nouru_/app/api_php/api_chat_send_unified.php",
    method: "POST",
    requiresSession: true,
    description: "Envoyer un message à une boutique (chat client ↔ fournisseur)",
  },
  chatMessages: {
    name: "chatMessages",
    path: "/nouru_/app/api_php/api_chat_thread.php",
    method: "GET",
    requiresSession: true,
    description: "Charge le thread d'une conversation client ↔ fournisseur avec médias",
  },
  conversationsList: {
    name: "conversationsList",
    path: "/nouru_/app/api_php/api_conversations_list.php",
    method: "GET",
    requiresSession: true,
    description: "Liste unifiée des conversations (client + fournisseur) avec non-lus et archivées",
  },
  conversationArchive: {
    name: "conversationArchive",
    path: "/nouru_/app/api_php/api_conversation_archive.php",
    method: "POST",
    requiresSession: true,
    description: "Archiver / désarchiver une conversation pour la perspective courante",
  },
};
