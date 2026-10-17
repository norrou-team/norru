/* eslint-disable no-console */
const API_PATH = "/00/htdocs/EVANTO/KIMRAH";
const AUTH_PATH = "/nouru_/app/api_php/api_mobile_auth.php";

function cleanBase(url) {
  return String(url || "").trim().replace(/\/+$/, "");
}

const env = process.env;
const baseUrl = cleanBase(
  env.NOURU_TEST_API_BASE_URL ||
    env.EXPO_PUBLIC_DEV_API_BASE_URL ||
    (env.EXPO_PUBLIC_DEV_PC_IP ? `http://${env.EXPO_PUBLIC_DEV_PC_IP}${API_PATH}` : "") ||
    env.EXPO_PUBLIC_API_BASE_URL ||
    `http://localhost${API_PATH}`
);

async function post(action, payload = {}, headers = {}) {
  const res = await fetch(`${baseUrl}${AUTH_PATH}`, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-Device-Id": "auth-smoke-test",
      "X-Device-Name": "NOURU auth smoke test",
      ...headers,
    },
    body: JSON.stringify({ action, ...payload }),
  });
  const text = await res.text();
  let json = {};
  try {
    json = text ? JSON.parse(text) : {};
  } catch {
    throw new Error(`Non JSON response HTTP ${res.status}: ${text.slice(0, 220)}`);
  }
  return { status: res.status, json };
}

function assert(ok, message, details) {
  if (!ok) {
    const suffix = details ? `\n${JSON.stringify(details, null, 2)}` : "";
    throw new Error(`${message}${suffix}`);
  }
}

function isPrivateBase(url) {
  try {
    const parsed = new URL(url);
    const host = String(parsed.hostname || "").toLowerCase();
    return (
      host === "localhost" ||
      host === "127.0.0.1" ||
      host === "::1" ||
      host.startsWith("10.") ||
      host.startsWith("192.168.") ||
      /^172\.(1[6-9]|2\d|3[01])\./.test(host)
    );
  } catch {
    return false;
  }
}

(async () => {
  const stamp = Date.now();
  const email = `nouru_smoke_${stamp}@example.local`;
  const password = `Nouru-${stamp}!`;

  console.log(`[auth-test] API: ${baseUrl}${AUTH_PATH}`);

  const register = await post("register", {
    name: "NOURU Smoke Test",
    email,
    password,
    phone: `+243${String(stamp).slice(-9)}`,
    country: "CD",
    role: "client",
  });
  assert(register.json.success, "Register failed", register);
  assert(register.json.email_verification_required === true, "Register should require email verification", register.json);
  console.log("[auth-test] register activation flow OK");

  assert(isPrivateBase(baseUrl), "Auth refresh smoke test requires a private/local API base URL for deterministic social login bootstrap", { baseUrl });

  const socialLogin = await post("social_login", {
    provider: "google",
    provider_user_id: `local-google-${stamp}`,
    email,
    name: "NOURU Smoke Test",
    first_name: "NOURU",
    last_name: "Smoke",
    email_verified: true,
  });
  assert(socialLogin.json.success, "Local social login bootstrap failed", socialLogin);
  assert(
    socialLogin.json.accessToken && socialLogin.json.refreshToken && socialLogin.json.session_id,
    "Local social login did not return token pair",
    socialLogin.json
  );
  console.log("[auth-test] local social bootstrap OK");

  const refresh = await post("refresh_token", { refresh_token: socialLogin.json.refreshToken }, { "X-Session-Id": socialLogin.json.session_id });
  assert(refresh.json.success, "Refresh failed", refresh);
  assert(refresh.json.accessToken && refresh.json.refreshToken, "Refresh did not rotate tokens", refresh.json);
  assert(refresh.json.refreshToken !== socialLogin.json.refreshToken, "Refresh token was not rotated", refresh.json);
  console.log("[auth-test] refresh rotation OK");

  const logout = await post("logout_device", { refresh_token: refresh.json.refreshToken }, { "X-Session-Id": refresh.json.session_id });
  assert(logout.json.success, "Logout device failed", logout);
  console.log("[auth-test] logout device OK");

  const revokedRefresh = await post("refresh_token", { refresh_token: refresh.json.refreshToken });
  assert(!revokedRefresh.json.success && revokedRefresh.status >= 400, "Revoked refresh token should fail", revokedRefresh);
  console.log("[auth-test] revoked refresh rejected OK");

  console.log("[auth-test] PASS");
})().catch((err) => {
  console.error("[auth-test] FAIL");
  console.error(err.message || err);
  process.exit(1);
});
