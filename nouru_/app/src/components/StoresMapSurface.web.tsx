import React, { useMemo } from "react";
import { Image, Pressable, StyleSheet, Text, View } from "react-native";
import type { DimensionValue } from "react-native";

import type { StoresMapSurfaceProps } from "./StoresMapSurface.types";

const DEFAULT_POINT = { latitude: -4.325, longitude: 15.3222 };
const MAP_PADDING = 0.14;

type ProjectedPoint = {
  id: string;
  left: DimensionValue;
  top: DimensionValue;
  label: string;
  featured: boolean;
  shop: StoresMapSurfaceProps["shops"][number];
};

function clamp01(value: number) {
  if (value < 0) return 0;
  if (value > 1) return 1;
  return value;
}

export default function StoresMapSurface({ featuredShop, shops, userLocation, onSelectShop }: StoresMapSurfaceProps) {
  const { projectedShops, userPoint } = useMemo(() => {
    const boundsPoints = [
      ...shops.filter((shop) => Number.isFinite(shop.latitude) && Number.isFinite(shop.longitude)),
      featuredShop && Number.isFinite(featuredShop.latitude) && Number.isFinite(featuredShop.longitude) ? featuredShop : null,
      userLocation,
    ].filter(Boolean) as Array<{ latitude: number; longitude: number }>;

    const seedPoints = boundsPoints.length > 0 ? boundsPoints : [DEFAULT_POINT];
    const latitudes = seedPoints.map((point) => point.latitude);
    const longitudes = seedPoints.map((point) => point.longitude);
    const minLat = Math.min(...latitudes);
    const maxLat = Math.max(...latitudes);
    const minLng = Math.min(...longitudes);
    const maxLng = Math.max(...longitudes);
    const latSpan = Math.max(maxLat - minLat, 0.08);
    const lngSpan = Math.max(maxLng - minLng, 0.08);

    const project = (latitude: number, longitude: number) => {
      const x = clamp01((longitude - minLng) / lngSpan);
      const y = clamp01((latitude - minLat) / latSpan);
      return {
        left: `${(MAP_PADDING + x * (1 - MAP_PADDING * 2)) * 100}%` as DimensionValue,
        top: `${(MAP_PADDING + (1 - y) * (1 - MAP_PADDING * 2)) * 100}%` as DimensionValue,
      };
    };

    return {
      projectedShops: shops
        .filter((shop) => Number.isFinite(shop.latitude) && Number.isFinite(shop.longitude))
        .map((shop) => ({
          id: shop.id,
          label: shop.name.charAt(0).toUpperCase(),
          featured: featuredShop?.id === shop.id,
          shop,
          ...project(shop.latitude as number, shop.longitude as number),
        })),
      userPoint: userLocation ? project(userLocation.latitude, userLocation.longitude) : null,
    };
  }, [featuredShop, shops, userLocation]);

  return (
    <View style={styles.map}>
      <View style={[styles.orbit, styles.orbitOne]} />
      <View style={[styles.orbit, styles.orbitTwo]} />
      <View style={[styles.orbit, styles.orbitThree]} />
      <View style={styles.grid} />

      <View style={styles.headerBadge}>
        <Text style={styles.headerBadgeTitle}>Carte des boutiques</Text>
        <Text style={styles.headerBadgeMeta}>{shops.length} points - apercu web</Text>
      </View>

      {userPoint ? (
        <>
          <View style={[styles.userPulse, { left: userPoint.left, top: userPoint.top }]} />
          <View style={[styles.userDot, { left: userPoint.left, top: userPoint.top }]} />
        </>
      ) : null}

      {projectedShops.map((point) => (
        <Pressable
          key={point.id}
          style={[
            styles.marker,
            point.featured ? styles.markerFeatured : null,
            { left: point.left, top: point.top },
          ]}
          onPress={() => onSelectShop?.(point.shop)}
        >
                    {point.shop.logo_url ? (
            <Image source={{ uri: point.shop.logo_url }} style={styles.markerImage} />
          ) : (
            <Text style={styles.markerText}>{point.label}</Text>
          )}
          <Text numberOfLines={1} style={styles.markerName}>{point.shop.name}</Text>
        </Pressable>
      ))}

      <View style={styles.footerLegend}>
        <Text style={styles.footerTitle}>{featuredShop?.name ?? "Explorer les boutiques"}</Text>
        <Text style={styles.footerMeta}>
          {featuredShop?.city || "Kinshasa"}
          {featuredShop?.distanceKm != null ? ` - ${featuredShop.distanceKm.toFixed(1)} km` : ""}
        </Text>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  map: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: "#16263C",
  },
  orbit: {
    position: "absolute",
    borderRadius: 999,
    backgroundColor: "rgba(125,211,252,0.08)",
  },
  orbitOne: {
    width: 240,
    height: 240,
    top: -60,
    right: -40,
  },
  orbitTwo: {
    width: 180,
    height: 180,
    bottom: 56,
    left: -32,
    backgroundColor: "rgba(244,68,44,0.12)",
  },
  orbitThree: {
    width: 120,
    height: 120,
    top: 140,
    left: "40%",
    backgroundColor: "rgba(255,255,255,0.05)",
  },
  grid: {
    ...StyleSheet.absoluteFillObject,
    borderColor: "rgba(255,255,255,0.06)",
    borderWidth: 1,
    opacity: 0.65,
  },
  headerBadge: {
    position: "absolute",
    top: 18,
    left: 18,
    right: 18,
    paddingHorizontal: 16,
    paddingVertical: 12,
    borderRadius: 16,
    backgroundColor: "rgba(9,20,34,0.66)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.08)",
  },
  headerBadgeTitle: {
    color: "#F8FAFC",
    fontSize: 16,
    fontWeight: "800",
  },
  headerBadgeMeta: {
    marginTop: 4,
    color: "rgba(226,232,240,0.82)",
    fontSize: 12,
    fontWeight: "600",
  },
  userPulse: {
    position: "absolute",
    width: 26,
    height: 26,
    marginLeft: -13,
    marginTop: -13,
    borderRadius: 13,
    backgroundColor: "rgba(96,165,250,0.22)",
    borderWidth: 1,
    borderColor: "rgba(191,219,254,0.45)",
  },
  userDot: {
    position: "absolute",
    width: 10,
    height: 10,
    marginLeft: -5,
    marginTop: -5,
    borderRadius: 5,
    backgroundColor: "#93C5FD",
  },
  marker: {
    position: "absolute",
    width: 42,
    height: 42,
    marginLeft: -21,
    marginTop: -21,
    borderRadius: 21,
    backgroundColor: "#FFFFFF",
    borderWidth: 2,
    borderColor: "rgba(255,255,255,0.92)",
    alignItems: "center",
    justifyContent: "center",
    shadowColor: "#020617",
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.2,
    shadowRadius: 10,
    elevation: 5,
  },
  markerFeatured: {
    borderColor: "#F97316",
    shadowOpacity: 0.28,
  },
  markerImage: {
    width: 32,
    height: 32,
    borderRadius: 16,
  },
  markerText: {
    color: "#1F2A44",
    fontSize: 14,
    fontWeight: "900",
  },
  markerName: {
    position: "absolute",
    top: 42,
    minWidth: 82,
    maxWidth: 120,
    paddingHorizontal: 7,
    paddingVertical: 3,
    borderRadius: 999,
    overflow: "hidden",
    backgroundColor: "rgba(15,23,42,0.82)",
    color: "#FFFFFF",
    fontSize: 10,
    fontWeight: "800",
    textAlign: "center",
  },
  footerLegend: {
    position: "absolute",
    left: 18,
    right: 18,
    bottom: 18,
    paddingHorizontal: 16,
    paddingVertical: 14,
    borderRadius: 18,
    backgroundColor: "rgba(9,20,34,0.78)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.08)",
  },
  footerTitle: {
    color: "#FFFFFF",
    fontSize: 15,
    fontWeight: "800",
  },
  footerMeta: {
    marginTop: 4,
    color: "rgba(226,232,240,0.84)",
    fontSize: 12,
    fontWeight: "600",
  },
});
