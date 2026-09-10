import React, { createContext, useContext, useEffect, useState, ReactNode } from "react";
import { getApiServerConfig, saveApiServerConfig, ApiServerConfig, buildServerUrl } from "../config/server";

interface ApiContextType {
  config: ApiServerConfig | null;
  updateConfig: (config: ApiServerConfig) => Promise<void>;
  buildUrl: (path: string) => string;
}

const ApiContext = createContext<ApiContextType | undefined>(undefined);

export function ApiProvider({ children }: { children: ReactNode }) {
  const [config, setConfig] = useState<ApiServerConfig | null>(null);

  useEffect(() => {
    async function loadConfig() {
      const cfg = await getApiServerConfig();
      setConfig(cfg);
    }
    loadConfig();
  }, []);

  const updateConfig = async (newConfig: ApiServerConfig) => {
    await saveApiServerConfig(newConfig);
    setConfig(newConfig);
  };

  const buildUrl = (path: string): string => {
    if (!config) return path; // Fallback if config not loaded
    return buildServerUrl(config, path);
  };

  return <ApiContext.Provider value={{ config, updateConfig, buildUrl }}>{children}</ApiContext.Provider>;
}

export function useApiConfig() {
  const context = useContext(ApiContext);
  if (!context) {
    throw new Error("useApiConfig must be used within ApiProvider");
  }
  return context;
}
