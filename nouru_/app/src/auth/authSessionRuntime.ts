type RuntimeAuth = {
  sessionId?: string | null;
  jwt?: string | null;
  refreshToken?: string | null;
  deviceId?: string | null;
  deviceName?: string | null;
};

type RefreshHandlerResult = { ok: boolean; error?: string };
type RefreshHandler = () => Promise<RefreshHandlerResult>;

const runtimeAuth: RuntimeAuth = {};
let runtimeRefreshHandler: RefreshHandler | null = null;

export function setRuntimeAuth(next: RuntimeAuth) {
  runtimeAuth.sessionId = next.sessionId || null;
  runtimeAuth.jwt = next.jwt || null;
  runtimeAuth.refreshToken = next.refreshToken || null;
  runtimeAuth.deviceId = next.deviceId || runtimeAuth.deviceId || null;
  runtimeAuth.deviceName = next.deviceName || runtimeAuth.deviceName || null;
}

export function clearRuntimeAuth() {
  runtimeAuth.sessionId = null;
  runtimeAuth.jwt = null;
  runtimeAuth.refreshToken = null;
}

export function getRuntimeAuth(): RuntimeAuth {
  return { ...runtimeAuth };
}

export function setRuntimeRefreshHandler(handler: RefreshHandler | null) {
  runtimeRefreshHandler = handler;
}

export async function runRuntimeRefreshHandler(): Promise<RefreshHandlerResult> {
  if (!runtimeRefreshHandler) return { ok: false, error: "refresh_handler_missing" };
  try {
    return await runtimeRefreshHandler();
  } catch (error: any) {
    return { ok: false, error: error?.message || "refresh_handler_failed" };
  }
}
