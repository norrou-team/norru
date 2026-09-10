import type { EndpointGroup } from "./types";

export const marketingEndpoints: EndpointGroup = {
  subscribers: {
    name: "subscribers",
    path: "/nouru_/app/api_php/subscriber.php",
    method: "GET",
    requiresSession: true,
    description: "Liste abonnes boutique",
  },
  socialMedia: {
    name: "socialMedia",
    path: "/nouru_/app/api_php/social-media.php",
    method: "GET",
    requiresSession: true,
    description: "Configuration reseaux sociaux",
  },
  sliders: {
    name: "sliders",
    path: "/nouru_/app/api_php/slider.php",
    method: "GET",
    requiresSession: true,
    description: "Gestion banniere/slider",
  },
};
