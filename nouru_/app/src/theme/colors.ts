export type AppColors = {
  headerTop: string;
  headerMiddle: string;
  primary: string;
  textOnDark: string;
  textMutedOnDark: string;
  bg: string;
  surface: string;
  border: string;
  text: string;
  textMuted: string;
};

export const lightColors: AppColors = {
  headerTop: "#132A36",
  headerMiddle: "#183544",
  primary: "#F4442C",
  textOnDark: "#FFFFFF",
  textMutedOnDark: "#CCCCCC",
  bg: "#FFFFFF",
  surface: "#FFFFFF",
  border: "#E6E6E6",
  text: "#111111",
  textMuted: "#666666",
};

export const darkColors: AppColors = {
  headerTop: "#09141D",
  headerMiddle: "#122535",
  primary: "#F4442C",
  textOnDark: "#FFFFFF",
  textMutedOnDark: "#C4CFD7",
  bg: "#061018",
  surface: "#101B25",
  border: "#1F3342",
  text: "#F3F7FA",
  textMuted: "#96A6B4",
};

export const colors = lightColors;
