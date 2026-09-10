import type { EndpointGroup } from "./types";

export const authEndpoints: EndpointGroup = {
  loginCustomer: {
    name: "loginCustomer",
    path: "/nouru_/app/api_php/ajax_login_customer.php",
    method: "POST",
    requiresSession: false,
    description: "Connexion client/fournisseur",
  },
  mobileAuth: {
    name: "mobileAuth",
    path: "/nouru_/app/api_php/api_mobile_auth.php",
    method: "POST",
    requiresSession: false,
    description: "Inscription, reset password, social login et creation boutique mobile",
  },
  logoutCustomer: {
    name: "logoutCustomer",
    path: "/nouru_/app/api_php/ajax_logout_customer.php",
    method: "POST",
    requiresSession: true,
    description: "Deconnexion utilisateur",
  },
  getMyBoutique: {
    name: "getMyBoutique",
    path: "/nouru_/app/api_php/ajax_get_my_boutique.php",
    method: "GET",
    requiresSession: true,
    description: "Boutique principale du fournisseur connecté",
  },
};
