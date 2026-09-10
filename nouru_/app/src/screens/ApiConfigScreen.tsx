import React, { useEffect, useState } from "react";
import {
  ActivityIndicator,
  Alert,
  Pressable,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { getApiServerConfig, saveApiServerConfig, testServerConnection, ApiServerConfig } from "../config/server";

export function ApiConfigScreen() {
  const [config, setConfig] = useState<ApiServerConfig | null>(null);
  const [hostname, setHostname] = useState("");
  const [port, setPort] = useState("80");
  const [protocol, setProtocol] = useState<"http" | "https">("http");
  const [basePath, setBasePath] = useState("");
  const [testing, setTesting] = useState(false);
  const [testResult, setTestResult] = useState<{ success: boolean; message: string } | null>(null);

  useEffect(() => {
    async function loadConfig() {
      const cfg = await getApiServerConfig();
      setConfig(cfg);
      setHostname(cfg.hostname);
      setPort(String(cfg.port));
      setProtocol(cfg.protocol);
      setBasePath(cfg.basePath);
    }
    loadConfig();
  }, []);

  const handleSave = async () => {
    const newConfig: ApiServerConfig = {
      hostname,
      port: parseInt(port, 10) || 80,
      protocol,
      basePath,
    };
    await saveApiServerConfig(newConfig);
    setConfig(newConfig);
    Alert.alert("Succès", "Configuration serveur sauvegardée");
  };

  const handleTest = async () => {
    const testConfig: ApiServerConfig = {
      hostname,
      port: parseInt(port, 10) || 80,
      protocol,
      basePath,
    };
    setTesting(true);
    const result = await testServerConnection(testConfig);
    setTestResult(result);
    setTesting(false);
  };

  if (!config) {
    return (
      <SafeAreaView style={styles.container}>
        <ActivityIndicator size="large" />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView contentContainerStyle={styles.content}>
        <Text style={styles.title}>Configuration du Serveur API</Text>
        <Text style={styles.subtitle}>
          Si les boutiques ne s'affichent pas, vérifiez l'adresse IP du serveur XAMPP
        </Text>

        <View style={styles.section}>
          <Text style={styles.label}>Protocole</Text>
          <View style={styles.buttonGroup}>
            <Pressable
              style={[styles.button, protocol === "http" && styles.buttonActive]}
              onPress={() => setProtocol("http")}
            >
              <Text style={styles.buttonText}>HTTP</Text>
            </Pressable>
            <Pressable
              style={[styles.button, protocol === "https" && styles.buttonActive]}
              onPress={() => setProtocol("https")}
            >
              <Text style={styles.buttonText}>HTTPS</Text>
            </Pressable>
          </View>
        </View>

        <View style={styles.section}>
          <Text style={styles.label}>Hostname / IP</Text>
          <TextInput
            style={styles.input}
            placeholder="Ex: 192.168.1.36 ou localhost"
            value={hostname}
            onChangeText={setHostname}
            editable={!testing}
          />
        </View>

        <View style={styles.section}>
          <Text style={styles.label}>Port</Text>
          <TextInput
            style={styles.input}
            placeholder="Ex: 80 ou 8080"
            value={port}
            onChangeText={setPort}
            keyboardType="number-pad"
            editable={!testing}
          />
        </View>

        <View style={styles.section}>
          <Text style={styles.label}>Chemin de base</Text>
          <TextInput
            style={styles.input}
            placeholder="/00/htdocs/EVANTO/KIMRAH"
            value={basePath}
            onChangeText={setBasePath}
            editable={!testing}
          />
        </View>

        {testResult && (
          <View style={[styles.section, testResult.success ? styles.successBox : styles.errorBox]}>
            <Text style={testResult.success ? styles.successText : styles.errorText}>
              {testResult.success ? "✓" : "✗"} {testResult.message}
            </Text>
          </View>
        )}

        <View style={styles.buttonRow}>
          <Pressable style={styles.testButton} onPress={handleTest} disabled={testing}>
            {testing ? (
              <ActivityIndicator color="white" />
            ) : (
              <Text style={styles.buttonText}>Tester la connexion</Text>
            )}
          </Pressable>
          <Pressable style={styles.saveButton} onPress={handleSave} disabled={testing}>
            <Text style={styles.buttonText}>Enregistrer</Text>
          </Pressable>
        </View>

        <View style={styles.section}>
          <Text style={styles.info}>
            📍 URL construite: {protocol}://{hostname}:{port}{basePath}/nouru_/app/api_php/api_boutiques_mobile.php
          </Text>
        </View>

        <View style={styles.section}>
          <Text style={styles.helpTitle}>💡 Aide</Text>
          <Text style={styles.helpText}>
            • Sur Android émulé: utilisez 10.0.2.2 pour localhost{"\n"}
            • Sur téléphone: utilisez l'IP du PC (ipconfig sur Windows){"\n"}
            • Le port est généralement 80 pour XAMPP{"\n"}
            • Vérifiez que XAMPP Apache soit en cours d'exécution
          </Text>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: "#f5f5f5" },
  content: { padding: 16 },
  title: { fontSize: 24, fontWeight: "bold", marginBottom: 8 },
  subtitle: { fontSize: 14, color: "#666", marginBottom: 16 },
  section: { marginBottom: 20 },
  label: { fontSize: 14, fontWeight: "600", marginBottom: 8, color: "#333" },
  input: {
    borderWidth: 1,
    borderColor: "#ccc",
    borderRadius: 8,
    padding: 12,
    fontSize: 14,
    backgroundColor: "white",
  },
  buttonGroup: { flexDirection: "row", gap: 8 },
  button: {
    flex: 1,
    paddingVertical: 10,
    paddingHorizontal: 12,
    borderWidth: 1,
    borderColor: "#ccc",
    borderRadius: 6,
    backgroundColor: "white",
    alignItems: "center",
  },
  buttonActive: { backgroundColor: "#4CAF50", borderColor: "#4CAF50" },
  buttonText: { color: "white", fontWeight: "600", fontSize: 14 },
  buttonRow: { flexDirection: "row", gap: 12 },
  testButton: {
    flex: 1,
    paddingVertical: 12,
    backgroundColor: "#2196F3",
    borderRadius: 8,
    alignItems: "center",
  },
  saveButton: {
    flex: 1,
    paddingVertical: 12,
    backgroundColor: "#4CAF50",
    borderRadius: 8,
    alignItems: "center",
  },
  successBox: { backgroundColor: "#d4edda", padding: 12, borderRadius: 6 },
  errorBox: { backgroundColor: "#f8d7da", padding: 12, borderRadius: 6 },
  successText: { color: "#155724", fontSize: 14 },
  errorText: { color: "#721c24", fontSize: 14 },
  info: { fontSize: 12, backgroundColor: "#e3f2fd", padding: 10, borderRadius: 6, color: "#1565c0" },
  helpTitle: { fontSize: 14, fontWeight: "bold", marginBottom: 8 },
  helpText: { fontSize: 13, color: "#555", lineHeight: 20 },
});
