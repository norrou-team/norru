import React from "react";
import { Image, StyleSheet, Text, View } from "react-native";
import MapView, { Circle, Marker } from "react-native-maps";

import type { StoresMapSurfaceProps } from "./StoresMapSurface.types";

const DEFAULT_REGION = {
  latitude: -4.325,
  longitude: 15.3222,
  latitudeDelta: 0.12,
  longitudeDelta: 0.12,
};

export default function StoresMapSurface({
  featuredShop,
  shops,
  userLocation,
  onSelectShop,
  customMapStyle,
}: StoresMapSurfaceProps) {
  const initialRegion = {
    latitude: featuredShop?.latitude ?? userLocation?.latitude ?? DEFAULT_REGION.latitude,
    longitude: featuredShop?.longitude ?? userLocation?.longitude ?? DEFAULT_REGION.longitude,
    latitudeDelta: DEFAULT_REGION.latitudeDelta,
    longitudeDelta: DEFAULT_REGION.longitudeDelta,
  };

  const region = userLocation
    ? {
        latitude: userLocation.latitude,
        longitude: userLocation.longitude,
        latitudeDelta: 0.08,
        longitudeDelta: 0.08,
      }
    : undefined;

  return (
    <MapView
      style={styles.map}
      initialRegion={initialRegion}
      region={region}
      customMapStyle={customMapStyle}
      showsUserLocation
      followsUserLocation
      showsMyLocationButton={false}
      toolbarEnabled={false}
    >
      {userLocation ? (
        <Circle
          center={{ latitude: userLocation.latitude, longitude: userLocation.longitude }}
          radius={Math.max(userLocation.accuracy ?? 20, 20)}
          strokeColor="rgba(72,149,239,0.45)"
          fillColor="rgba(72,149,239,0.14)"
        />
      ) : null}

      {shops.map((shop) => {
        if (!Number.isFinite(shop.latitude) || !Number.isFinite(shop.longitude)) {
          return null;
        }

        return (
          <Marker
            key={`map-${shop.id}`}
            coordinate={{ latitude: shop.latitude as number, longitude: shop.longitude as number }}
            title={shop.name}
            description={`${shop.city} - ${shop.products} produits`}
            onPress={() => onSelectShop?.(shop)}
          >
                        <View style={styles.markerShell}>
              <View style={styles.marker}>
                {shop.logo_url ? (
                  <Image source={{ uri: shop.logo_url }} style={styles.markerImage} />
                ) : (
                  <Text style={styles.markerText}>{shop.name.charAt(0).toUpperCase()}</Text>
                )}
              </View>
              <Text numberOfLines={1} style={styles.markerLabel}>{shop.name}</Text>
            </View>
          </Marker>
        );
      })}
    </MapView>
  );
}

const styles = StyleSheet.create({
  map: {
    ...StyleSheet.absoluteFillObject,
  },
  markerShell: {
    alignItems: "center",
    overflow: "visible",
  },
  marker: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: "#FFFFFF",
    borderWidth: 2,
    borderColor: "rgba(255,255,255,0.92)",
    alignItems: "center",
    justifyContent: "center",
    shadowColor: "#0F172A",
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.18,
    shadowRadius: 10,
    elevation: 5,
  },
  markerImage: {
    width: 32,
    height: 32,
    borderRadius: 16,
  },
  markerText: {
    fontSize: 14,
    fontWeight: "900",
    color: "#1F2A44",
  },
  markerLabel: {
    marginTop: 4,
    maxWidth: 96,
    paddingHorizontal: 7,
    paddingVertical: 3,
    borderRadius: 999,
    overflow: "hidden",
    backgroundColor: "rgba(15,23,42,0.78)",
    color: "#FFFFFF",
    fontSize: 10,
    fontWeight: "800",
    textAlign: "center",
  },
});
