import type { MapStyleElement } from "react-native-maps";

export type MapUserLocation = {
  latitude: number;
  longitude: number;
  accuracy?: number;
};

export type StoresMapShop = {
  id: string;
  name: string;
  city: string;
  rating: number;
  category: string;
  products: number;
  latitude?: number;
  longitude?: number;
  logo_url?: string | null;
  distanceKm?: number;
};

export type StoresMapSurfaceProps = {
  featuredShop?: StoresMapShop | null;
  shops: StoresMapShop[];
  userLocation: MapUserLocation | null;
  onSelectShop?: (shop: StoresMapShop) => void;
  customMapStyle?: MapStyleElement[];
};
