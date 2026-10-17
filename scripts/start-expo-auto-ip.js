const os = require("os");
const fs = require("fs");
const path = require("path");
const { spawn } = require("child_process");

const VIRTUAL_INTERFACE_RE = /(virtual|vmware|vbox|docker|wsl|hyper-v|vethernet|loopback|tap|tailscale|wireguard|anyconnect|openvpn|vpn|zerotier)/i;

function privateScore(address) {
  if (/^192\.168\./.test(address)) return 300;
  if (/^172\.(1[6-9]|2\d|3[0-1])\./.test(address)) return 220;
  if (/^10\./.test(address)) return 160;
  return 0;
}

function interfaceScore(name, address) {
  let score = privateScore(address);
  if (!score) return 0;
  if (VIRTUAL_INTERFACE_RE.test(name)) score -= 220;
  if (/wi-?fi|wireless|wlan/i.test(name)) score += 45;
  if (/ethernet|lan/i.test(name)) score += 30;
  if (/^169\.254\./.test(address)) score -= 500;
  return score;
}

function detectLanIp() {
  const candidates = [];
  const nets = os.networkInterfaces();
  for (const [name, entries] of Object.entries(nets)) {
    for (const entry of entries || []) {
      if (!entry || entry.family !== "IPv4" || entry.internal) continue;
      const address = entry.address;
      const score = interfaceScore(name, address);
      if (score <= 0) continue;
      candidates.push({ name, address, score });
    }
  }
  candidates.sort((a, b) => b.score - a.score);
  return candidates[0] || null;
}

function cleanEnv(env) {
  const out = {};
  const seen = new Map();
  for (const [key, value] of Object.entries(env)) {
    if (!key || key.startsWith("=") || value === undefined || value === null) continue;
    const cleanValue = String(value);
    if (key.includes("\0") || cleanValue.includes("\0")) continue;
    if (process.platform === "win32") {
      const normalizedKey = key.toUpperCase();
      const existingKey = seen.get(normalizedKey);
      if (existingKey) {
        if (normalizedKey === "PATH" && existingKey !== "Path" && key === "Path") {
          delete out[existingKey];
          out[key] = cleanValue;
          seen.set(normalizedKey, key);
        }
        continue;
      }
      seen.set(normalizedKey, key);
    }
    out[key] = cleanValue;
  }
  return out;
}

function getNodeMajorVersion() {
  const major = Number.parseInt(process.versions.node.split(".")[0], 10);
  return Number.isFinite(major) ? major : 0;
}

function quoteCmdArg(arg) {
  const raw = String(arg);
  if (!/[\s"&<>|^]/.test(raw)) return raw;
  return `"${raw.replace(/"/g, '\\"')}"`;
}

const rawArgs = process.argv.slice(2);
const printOnly = rawArgs.includes("--print-ip");
const webMode = rawArgs.includes("--web");
// --dev-client : build de développement (APK installé) au lieu d'Expo Go.
const devClientMode = rawArgs.includes("--dev-client");
const extraArgs = rawArgs.filter((arg) => arg !== "--web" && arg !== "--print-ip" && arg !== "--dev-client");
const detected = detectLanIp();
const hostname = process.env.REACT_NATIVE_PACKAGER_HOSTNAME || detected?.address || "";
const shouldSkipDependencyValidation =
  getNodeMajorVersion() >= 22 &&
  process.env.EXPO_FORCE_DEPENDENCY_VALIDATION !== "1" &&
  !process.env.EXPO_NO_DEPENDENCY_VALIDATION;

if (!hostname) {
  console.warn("[expo-auto-ip] Aucune IPv4 LAN detectee. Expo va choisir automatiquement.");
} else {
  console.log(`[expo-auto-ip] IP LAN utilisee: ${hostname}${detected ? ` (${detected.name})` : ""}`);
}

if (shouldSkipDependencyValidation) {
  console.warn(
    `[expo-auto-ip] Node ${process.versions.node} detecte: validation Expo des dependances desactivee pour eviter un crash connu du CLI Expo. Definissez EXPO_FORCE_DEPENDENCY_VALIDATION=1 pour la reactiver.`
  );
}

if (printOnly) process.exit(hostname ? 0 : 1);

const expoArgs = webMode
  ? ["expo", "start", "--web", "--host", "lan", "--clear", ...extraArgs]
  : ["expo", "start", "--lan", devClientMode ? "--dev-client" : "--go", "--clear", ...extraArgs];

const env = {
  ...cleanEnv(process.env),
  ...(shouldSkipDependencyValidation ? { EXPO_NO_DEPENDENCY_VALIDATION: "1" } : {}),
  ...(hostname ? { REACT_NATIVE_PACKAGER_HOSTNAME: hostname } : {}),
  ...(hostname ? { EXPO_PUBLIC_DEV_PC_IP: hostname } : {}),
  ...(hostname ? { EXPO_PUBLIC_DEV_API_BASE_URL: `http://${hostname}/00/htdocs/EVANTO/KIMRAH` } : {}),
  NOURU_API_HOST: process.env.NOURU_API_HOST || "127.0.0.1",
  NOURU_API_PORT: process.env.NOURU_API_PORT || "8088",
  PYTHONUNBUFFERED: "1",
  EXPO_PUBLIC_APP_ENV: process.env.EXPO_PUBLIC_APP_ENV || "development",
};

function startRealtimeService(runtimeEnv) {
  if (process.env.NOURU_START_REALTIME === "0") return null;
  const script = path.join(__dirname, "..", "realtime", "socket-server.js");
  console.log("[expo-auto-ip] Demarrage serveur temps reel Socket.IO...");
  const service = spawn(process.execPath, [script], {
    stdio: "inherit",
    shell: false,
    env: runtimeEnv,
  });
  service.on("error", (error) => {
    console.warn("[expo-auto-ip] Temps reel indisponible:", error.message || error);
  });
  service.on("exit", (code, signal) => {
    if (code === 0 || signal) return;
    console.warn(`[expo-auto-ip] Le serveur temps reel s'est arrete avec le code ${code}.`);
  });
  return service;
}

function resolveAiPythonExecutable() {
  const venvPython = process.platform === "win32"
    ? path.join(__dirname, "..", "ai_services", ".venv", "Scripts", "python.exe")
    : path.join(__dirname, "..", "ai_services", ".venv", "bin", "python");
  if (fs.existsSync(venvPython)) return venvPython;
  if (process.env.PYTHON && process.env.PYTHON.trim()) return process.env.PYTHON.trim();
  return process.platform === "win32" ? "python" : "python3";
}

function startAiService(runtimeEnv) {
  if (process.env.NOURU_START_AI === "0") return null;
  const pythonExecutable = resolveAiPythonExecutable();
  const cwd = path.join(__dirname, "..");
  console.log(
    `[expo-auto-ip] Demarrage service IA Python sur ${runtimeEnv.NOURU_API_HOST}:${runtimeEnv.NOURU_API_PORT}...`
  );
  const service = spawn(pythonExecutable, ["-u", "-m", "ai_services.api_server"], {
    cwd,
    stdio: "inherit",
    shell: false,
    env: runtimeEnv,
  });
  service.on("error", (error) => {
    console.warn("[expo-auto-ip] Service IA indisponible:", error.message || error);
    console.warn("[expo-auto-ip] Executez npm run ai:install si l'environnement Python est absent.");
  });
  service.on("exit", (code, signal) => {
    if (code === 0 || signal) return;
    console.warn(
      `[expo-auto-ip] Le service IA s'est arrete avec le code ${code}. L'app continue avec la recherche SQL locale.`
    );
  });
  return service;
}

const realtime = startRealtimeService(env);
const aiService = startAiService(env);

const command = process.platform === "win32" ? "cmd.exe" : "npx";
const args =
  process.platform === "win32"
    ? ["/d", "/s", "/c", ["npx", ...expoArgs].map(quoteCmdArg).join(" ")]
    : expoArgs;

const child = spawn(command, args, {
  stdio: "inherit",
  shell: false,
  env,
});

function stopServices() {
  for (const service of [realtime, aiService]) {
    if (service && !service.killed) {
      try { service.kill(); } catch {}
    }
  }
}

child.on("error", (error) => {
  stopServices();
  console.error("[expo-auto-ip] Impossible de lancer Expo:", error.message || error);
  process.exit(1);
});

child.on("exit", (code, signal) => {
  stopServices();
  if (signal) process.kill(process.pid, signal);
  process.exit(code ?? 0);
});

process.on("SIGINT", () => {
  stopServices();
  if (!child.killed) child.kill("SIGINT");
});

process.on("SIGTERM", () => {
  stopServices();
  if (!child.killed) child.kill("SIGTERM");
});
