import type { Product } from "../../types/Product";

export type SmartBanner = {
  id: string;
  title: string;
  subtitle: string;
  buttonText?: string;
  buttonUrl?: string;
  imageUrl?: string;
  boutiqueName?: string;
};

export type HomeBanner = {
  id: string;
  title: string;
  tag?: string;
  subtitle?: string;
  imageUrl: string;
  linkType: "none" | "category" | "product" | "search" | "stores" | "live" | string;
  linkValue?: string;
};

export type SmartCategory = {
  id: number;
  name: string;
  products: number;
  imageUrl?: string;
};

export type CategoriesBrowseResponse = {
  success: boolean;
  error?: string;
  categories?: SmartCategory[];
  category?: { id: number; name: string };
  subcategories?: SmartCategory[];
  products?: Product[];
};

export type SmartLive = {
  id: string;
  boutiqueId: number;
  boutiqueName: string;
  title: string;
  status: "live" | "scheduled" | string;
  viewers: number;
  products: number;
  startsAt?: string;
};

export type SmartShop = {
  id: string;
  name: string;
  city: string;
  country?: string;
  rating: number;
  products: number;
  logoUrl?: string | null;
  following?: boolean;
  recommendationReason?: string;
};

export type SmartHomeSections = {
  continue_shopping?: Product[];
  recommended?: Product[];
  because_viewed?: Product[];
  flash_offers?: Product[];
  trending?: Product[];
  local_trending?: Product[];
  national_trending?: Product[];
  live_commerce?: SmartLive[];
  recommended_shops?: SmartShop[];
  popular?: Product[];
  ambassador?: Product[];
  new_arrivals?: Product[];
  nearby?: Product[];
  recently_viewed?: Product[];
};

export type SmartHomeResponse = {
  success: boolean;
  error?: string;
  personalized?: boolean;
  model?: string;
  banners?: SmartBanner[];
  homeBanners?: HomeBanner[];
  categories?: SmartCategory[];
  sections?: SmartHomeSections;
  products?: Product[];
  suppliers?: SmartShop[];
  sectionOrder?: string[];
  trendWindows?: Record<string, string>;
  /** Carte Nourú IA de l'accueil, propre à chaque client (salutation, information utile, demandes prêtes). */
  assistant?: { greeting: string; insight: string; prompts: string[]; personalized: boolean };
  generated_at?: string;
  cache?: "hit" | "miss" | string;
  profile?: {
    customerId?: number | null;
    level?: "anonymous" | "new" | "active" | string;
    country?: string;
    province?: string;
    city?: string;
    signals?: number;
    preferredCategories?: string[];
    preferredBrands?: string[];
    preferredSearchTerms?: string[];
    preferredPriceMin?: number;
    preferredPriceMax?: number;
  };
};
