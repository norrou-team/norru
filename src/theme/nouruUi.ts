/** Palette de l'assistant Nourú IA, de la recherche et de la carte d'accueil : blanc / noir, un seul accent. */
export type NouruUi = ReturnType<typeof nouruUi>;

export function nouruUi(isDark: boolean) {
  return {
    isDark,
    bg: isDark ? "#0A0A0A" : "#FFFFFF",
    card: isDark ? "#141414" : "#FFFFFF",
    soft: isDark ? "#1C1C1C" : "#F4F4F2",
    border: isDark ? "#2A2A2A" : "#E8E6E1",
    ink: isDark ? "#F4F4F4" : "#141414",
    onInk: isDark ? "#141414" : "#FFFFFF",
    text: isDark ? "#F4F4F4" : "#141414",
    muted: isDark ? "#A3A3A3" : "#6B6B6B",
    faint: isDark ? "#6F6F6F" : "#9A9A94",
    accent: "#C8441A",
    ok: isDark ? "#4ADE80" : "#15803D",
    danger: "#B91C1C",
    // Teintes douces derrière les photos (avant leur chargement ou sans photo).
    tiles: isDark ? ["#1F1C18", "#1C1C1B", "#1A1D1B", "#1B1D20", "#201C1D"] : ["#EFE6D8", "#E9E6E1", "#E4E9E4", "#E2E6EA", "#EAE3E4"],
  };
}

export function tileColor(ui: NouruUi, seed: string | number | undefined): string {
  const n = Math.abs(Number(seed) || String(seed ?? "").split("").reduce((a, c) => a + c.charCodeAt(0), 0));
  return ui.tiles[n % ui.tiles.length];
}
