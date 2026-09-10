import type { EndpointGroup } from "./types";

export const profileEndpoints: EndpointGroup = {
  getProfile: {
    name: "getProfile",
    path: "/nouru_/app/api_php/ajax_get_profile.php",
    method: "GET",
    requiresSession: true,
    description: "Recuperer le profil utilisateur connecte",
  },
  updateProfile: {
    name: "updateProfile",
    path: "/nouru_/app/api_php/ajax_update_profile.php",
    method: "POST",
    requiresSession: true,
    description: "Mettre a jour le profil utilisateur",
  },
  deleteAccount: {
    name: "deleteAccount",
    path: "/nouru_/app/api_php/api_delete_account.php",
    method: "POST",
    requiresSession: true,
    description: "Desactiver et anonymiser le compte utilisateur connecte",
  },
};
