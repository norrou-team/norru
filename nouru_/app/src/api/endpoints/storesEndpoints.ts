import type { EndpointGroup } from "./types";

export const storesEndpoints: EndpointGroup = {
  listStores: {
    name: "listStores",
    path: "/nouru_/app/api_php/api_boutiques_mobile.php",
    method: "GET",
    requiresSession: false,
    description: "Liste boutiques avec filtres recherche/type/pays/ville",
  },
  storeDetail: {
    name: "storeDetail",
    path: "/nouru_/app/api_php/api_boutique_detail.php",
    method: "GET",
    requiresSession: false,
    description: "Détail d'une boutique (info + produits + avis) par id",
  },
};
