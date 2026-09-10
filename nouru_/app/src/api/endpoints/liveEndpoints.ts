import type { EndpointGroup } from "./types";

export const liveEndpoints: EndpointGroup = {
  liveCommerce: {
    name: "liveCommerce",
    path: "/nouru_/app/api_php/api_live_commerce.php",
    method: "POST",
    requiresSession: false,
    description: "Live commerce dynamique: creation, streaming, interactions, produits et statistiques",
  },
  liveAdmin: {
    name: "liveAdmin",
    path: "/nouru_/app/api_php/ajax_live_admin.php",
    method: "POST",
    requiresSession: true,
    description: "Gestion live vendeur (create/list/start/end/etc.)",
  },
  liveLike: {
    name: "liveLike",
    path: "/nouru_/app/api_php/ajax_live_like.php",
    method: "POST",
    requiresSession: false,
    description: "Reaction like en live",
  },
  liveShare: {
    name: "liveShare",
    path: "/nouru_/app/api_php/ajax_live_share.php",
    method: "POST",
    requiresSession: false,
    description: "Partage de live",
  },
  livekitToken: {
    name: "livekitToken",
    path: "/livekit/token-service.php",
    method: "POST",
    requiresSession: false,
    description: "Token LiveKit securise pour video/audio live commerce",
  },
  livekitRoom: {
    name: "livekitRoom",
    path: "/livekit/room-service.php",
    method: "POST",
    requiresSession: true,
    description: "Creation, statut et fin de session LiveKit",
  },
};
