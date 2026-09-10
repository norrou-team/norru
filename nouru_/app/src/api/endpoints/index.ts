import { authEndpoints } from "./authEndpoints";
import { profileEndpoints } from "./profileEndpoints";
import { dashboardEndpoints } from "./dashboardEndpoints";
import { productsEndpoints } from "./productsEndpoints";
import { storesEndpoints } from "./storesEndpoints";
import { liveEndpoints } from "./liveEndpoints";
import { marketingEndpoints } from "./marketingEndpoints";
import { socialEndpoints } from "./socialEndpoints";
import { commerceEndpoints } from "./commerceEndpoints";
import type { EndpointRegistry } from "./types";

export const endpoints: EndpointRegistry = {
  auth: authEndpoints,
  profile: profileEndpoints,
  dashboard: dashboardEndpoints,
  products: productsEndpoints,
  stores: storesEndpoints,
  live: liveEndpoints,
  marketing: marketingEndpoints,
  social: socialEndpoints,
  commerce: commerceEndpoints,
};

export function getEndpointPath(group: keyof EndpointRegistry, key: string): string | null {
  const entry = endpoints[group]?.[key];
  return entry?.path ?? null;
}
