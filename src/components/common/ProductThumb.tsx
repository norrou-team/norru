import React, { memo, useEffect, useRef, useState } from "react";
import { Animated, type ImageResizeMode, type ImageStyle, type StyleProp } from "react-native";

/**
 * Miniature d'une photo produit (grilles) : version réduite générée par scripts/make_thumbnails.py
 * (dossier `_thumbs`, 640 px, ~4 fois plus légère), avec retour automatique à l'original si la miniature
 * n'existe pas encore (photo toute neuve). Apparition en fondu : pas d'image qui « claque ».
 */
export function thumbUrl(url?: string | null): string {
  const raw = String(url || "");
  if (!raw || /\/_thumbs\//.test(raw)) return raw;
  if (raw.includes("/nouru_/app/src/uploads/")) return raw.replace("/nouru_/app/src/uploads/", "/nouru_/app/src/uploads/_thumbs/");
  if (raw.includes("/boutique/admin_fin/assets/uploads/")) return raw.replace("/boutique/admin_fin/assets/uploads/", "/boutique/admin_fin/assets/uploads/_thumbs/");
  return raw;
}

type Props = {
  uri?: string | null;
  style?: StyleProp<ImageStyle>;
  resizeMode?: ImageResizeMode;
};

function ProductThumbBase({ uri, style, resizeMode = "cover" }: Props) {
  const original = String(uri || "");
  const thumb = thumbUrl(original);
  const [src, setSrc] = useState(thumb);
  const fade = useRef(new Animated.Value(0)).current;
  useEffect(() => { setSrc(thumbUrl(original)); fade.setValue(0); }, [original, fade]);
  if (!original) return null;
  return (
    <Animated.Image
      source={{ uri: src }}
      style={[style, { opacity: fade }]}
      resizeMode={resizeMode}
      onLoad={() => Animated.timing(fade, { toValue: 1, duration: 180, useNativeDriver: true }).start()}
      onError={() => { if (src !== original) setSrc(original); }}
    />
  );
}

export const ProductThumb = memo(ProductThumbBase);
