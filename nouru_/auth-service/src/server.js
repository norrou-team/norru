const express = require("express");
const helmet = require("helmet");
const cors = require("cors");
const jwt = require("jsonwebtoken");
const bcrypt = require("bcryptjs");
const mysql = require("mysql2/promise");
const Redis = require("ioredis");

const PORT = Number(process.env.PORT || 4101);
const JWT_SECRET = process.env.NOURU_JWT_SECRET || process.env.JWT_SECRET || "nouru-local-dev-secret-change-me";
const ACCESS_TTL_SECONDS = 15 * 60;
const REFRESH_TTL_SECONDS = 30 * 24 * 60 * 60;

const pool = mysql.createPool({
  host: process.env.DB_HOST || "127.0.0.1",
  port: Number(process.env.DB_PORT || 3306),
  user: process.env.DB_USER || "root",
  password: process.env.DB_PASSWORD || "",
  database: process.env.DB_NAME || process.env.MYSQL_DATABASE || "kimrah",
  waitForConnections: true,
  connectionLimit: Number(process.env.DB_POOL || 10),
  charset: "utf8mb4",
});

const redis = process.env.REDIS_URL ? new Redis(process.env.REDIS_URL) : null;
const app = express();
const localRate = new Map();

app.use(helmet());
app.use(cors({ origin: process.env.CORS_ORIGIN ? process.env.CORS_ORIGIN.split(",") : true, credentials: false }));
app.use(express.json({ limit: "96kb" }));

function clean(value) {
  return String(value || "").trim();
}

function clientIp(req) {
  return clean(req.headers["x-forwarded-for"] || req.socket.remoteAddress || "");
}

function deviceId(req) {
  return clean(req.headers["x-device-id"] || req.body.device_id || req.headers["x-session-id"] || "unknown-device").slice(0, 120);
}

function sessionId() {
  return `${Date.now().toString(36)}_${Math.random().toString(36).slice(2)}_${Math.random().toString(36).slice(2)}`;
}

function signToken(type, user, sid, devId, ttlSeconds) {
  return jwt.sign(
    {
      sub: Number(user.cust_id),
      email: user.cust_email || "",
      role: String(user.type_user || "client").toLowerCase(),
      sid,
      device_id: devId,
      type,
    },
    JWT_SECRET,
    { expiresIn: ttlSeconds, issuer: "nouru-auth-service" }
  );
}

async function isBlacklisted(token) {
  if (!token) return false;
  const key = `nouru:blacklist:${hashToken(token)}`;
  if (redis) return (await redis.exists(key)) === 1;
  const [rows] = await pool.query("SELECT 1 FROM tbl_token_blacklist WHERE token_hash = SHA2(?, 256) AND expires_at > NOW() LIMIT 1", [token]);
  return rows.length > 0;
}

async function blacklistToken(token, type, custId, sid, reason, ttlSeconds = REFRESH_TTL_SECONDS) {
  if (!token) return;
  const key = `nouru:blacklist:${hashToken(token)}`;
  if (redis) await redis.set(key, reason || "revoked", "EX", ttlSeconds);
  await pool.query(
    "INSERT IGNORE INTO tbl_token_blacklist (token_hash, token_type, cust_id, session_id, reason, expires_at) VALUES (SHA2(?, 256), ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))",
    [token, type, custId || null, sid || null, reason || "revoked", ttlSeconds]
  );
}

function hashToken(token) {
  return require("crypto").createHash("sha256").update(token).digest("hex");
}

async function verifyPassword(password, stored) {
  const hash = String(stored || "").trim();
  if (!password || !hash) return false;
  if (/^\$2y\$/.test(hash) || /^\$2[ab]\$/.test(hash)) {
    return bcrypt.compare(password, hash.replace(/^\$2y\$/, "$2a$"));
  }
  if (/^[a-f0-9]{32}$/i.test(hash)) {
    return require("crypto").createHash("md5").update(password).digest("hex").toLowerCase() === hash.toLowerCase();
  }
  return hash === password;
}

async function rateLimit(req, action, accountKey = "", limit = 18, windowSeconds = 600) {
  const key = `${action}:${clientIp(req)}:${deviceId(req)}:${accountKey}`.toLowerCase();
  const now = Date.now();
  const current = localRate.get(key) || { count: 0, resetAt: now + windowSeconds * 1000 };
  if (current.resetAt < now) {
    current.count = 0;
    current.resetAt = now + windowSeconds * 1000;
  }
  current.count += 1;
  localRate.set(key, current);
  if (current.count > limit) {
    const err = new Error("Trop de tentatives. Reessayez dans quelques minutes.");
    err.status = 429;
    throw err;
  }
}

async function issueTokens(user, req, sid = sessionId()) {
  const devId = deviceId(req);
  const accessToken = signToken("access", user, sid, devId, ACCESS_TTL_SECONDS);
  const refreshToken = signToken("refresh", user, sid, devId, REFRESH_TTL_SECONDS);
  await pool.query(
    `INSERT INTO tbl_user_sessions
      (session_id, cust_id, device_id, device_name, os, ip_address, access_token_hash, refresh_token_hash, refresh_expires_at, created_at, last_activity, revoked_at, is_active)
      VALUES (?, ?, ?, ?, ?, ?, SHA2(?, 256), SHA2(?, 256), DATE_ADD(NOW(), INTERVAL ? SECOND), NOW(), NOW(), NULL, 1)
      ON DUPLICATE KEY UPDATE
        access_token_hash = VALUES(access_token_hash),
        refresh_token_hash = VALUES(refresh_token_hash),
        refresh_expires_at = VALUES(refresh_expires_at),
        last_activity = NOW(),
        revoked_at = NULL,
        is_active = 1`,
    [
      sid,
      user.cust_id,
      devId,
      clean(req.headers["x-device-name"] || req.body.device_name || req.headers["user-agent"] || "NOURU device").slice(0, 180),
      clean(req.body.os || ""),
      clientIp(req),
      accessToken,
      refreshToken,
      REFRESH_TTL_SECONDS,
    ]
  );
  return { session_id: sid, accessToken, refreshToken, expiresIn: ACCESS_TTL_SECONDS, refreshExpiresIn: REFRESH_TTL_SECONDS };
}

function isVendor(row) {
  return String(row.type_user || "client").toLowerCase() === "fournisseur";
}

async function findVendorBoutique(ownerId) {
  const [rows] = await pool.query(
    `SELECT id, nom_boutique, type_boutique, description_boutique, actif
     FROM tbl_boutiques
     WHERE id_proprietaire = ?
     ORDER BY actif DESC, id DESC
     LIMIT 1`,
    [Number(ownerId)]
  );
  const boutique = rows[0];
  if (!boutique) return null;
  return {
    boutique_id: Number(boutique.id),
    nom_boutique: boutique.nom_boutique || "",
    type_boutique_id: boutique.type_boutique ? Number(boutique.type_boutique) : null,
    description_boutique: boutique.description_boutique || "",
    boutique_actif: Number(boutique.actif || 0) === 1,
  };
}

async function publicUser(row) {
  const baseUser = {
    id: Number(row.cust_id),
    name: row.cust_name || "",
    email: row.cust_email || "",
    phone: row.cust_phone || "",
    type_user: String(row.type_user || "client").toLowerCase(),
    email_verified: Number(row.email_verified || row.cust_status || 0) === 1,
    phone_verified: Number(row.phone_verified || 0) === 1,
  };
  if (!isVendor(row)) return baseUser;
  const boutique = await findVendorBoutique(row.cust_id);
  return {
    ...baseUser,
    boutique_id: boutique?.boutique_id ?? null,
    nom_boutique: boutique?.nom_boutique ?? null,
    type_boutique_id: boutique?.type_boutique_id ?? null,
    description_boutique: boutique?.description_boutique ?? null,
    boutique_actif: boutique?.boutique_actif ?? false,
  };
}

app.get("/health", (_req, res) => res.json({ success: true, service: "nouru-auth-service" }));

app.post("/auth/login", async (req, res, next) => {
  try {
    const identifier = clean(req.body.identifier || req.body.email || req.body.phone).toLowerCase();
    const password = String(req.body.password || "");
    await rateLimit(req, "login", identifier);
    if (!identifier || !password) return res.status(422).json({ success: false, error: "Identifiant et mot de passe requis." });
    const isEmail = identifier.includes("@");
    const sql = isEmail
      ? "SELECT * FROM tbl_customer WHERE cust_email = ? LIMIT 1"
      : 'SELECT * FROM tbl_customer WHERE REPLACE(REPLACE(REPLACE(REPLACE(cust_phone, " ", ""), "-", ""), ".", ""), "+", "") = ? LIMIT 1';
    const [rows] = await pool.query(sql, [isEmail ? identifier : identifier.replace(/\D/g, "")]);
    const user = rows[0];
    if (!user || !(await verifyPassword(password, user.cust_password))) {
      return res.status(401).json({ success: false, error: "Identifiants incorrects." });
    }
    if (Number(user.cust_status || 1) !== 1) return res.status(403).json({ success: false, error: "Compte inactif." });
    const tokens = await issueTokens(user, req);
    res.json({ success: true, ...tokens, jwt: tokens.accessToken, user: await publicUser(user) });
  } catch (err) {
    next(err);
  }
});

app.post("/auth/refresh", async (req, res, next) => {
  try {
    const refreshToken = clean(req.body.refresh_token || req.body.refreshToken);
    if (!refreshToken) return res.status(422).json({ success: false, error: "Refresh token requis." });
    if (await isBlacklisted(refreshToken)) return res.status(401).json({ success: false, error: "Session revoquee." });
    const decoded = jwt.verify(refreshToken, JWT_SECRET, { issuer: "nouru-auth-service" });
    if (decoded.type !== "refresh") return res.status(401).json({ success: false, error: "Token invalide." });
    const [rows] = await pool.query(
      `SELECT c.* FROM tbl_user_sessions s
       JOIN tbl_customer c ON c.cust_id = s.cust_id
       WHERE s.refresh_token_hash = SHA2(?, 256) AND s.is_active = 1 AND s.revoked_at IS NULL AND s.refresh_expires_at > NOW()
       LIMIT 1`,
      [refreshToken]
    );
    const user = rows[0];
    if (!user) return res.status(401).json({ success: false, error: "Session expiree." });
    await blacklistToken(refreshToken, "refresh", user.cust_id, decoded.sid, "rotated", REFRESH_TTL_SECONDS);
    const tokens = await issueTokens(user, req, decoded.sid);
    res.json({ success: true, ...tokens, jwt: tokens.accessToken, user: await publicUser(user) });
  } catch (err) {
    next(err);
  }
});

app.post("/auth/logout", async (req, res, next) => {
  try {
    const refreshToken = clean(req.body.refresh_token || req.body.refreshToken);
    let sid = clean(req.body.session_id || req.headers["x-session-id"]);
    let custId = null;
    if (refreshToken) {
      try {
        const decoded = jwt.decode(refreshToken) || {};
        sid = sid || clean(decoded.sid);
        custId = Number(decoded.sub || 0) || null;
      } catch {}
      await blacklistToken(refreshToken, "refresh", custId, sid, "logout", REFRESH_TTL_SECONDS);
    }
    if (sid) await pool.query("UPDATE tbl_user_sessions SET is_active = 0, revoked_at = NOW(), last_activity = NOW() WHERE session_id = ?", [sid]);
    res.json({ success: true });
  } catch (err) {
    next(err);
  }
});

app.use((err, _req, res, _next) => {
  const status = Number(err.status || 500);
  if (status >= 500) console.error(err);
  res.status(status).json({ success: false, error: status >= 500 ? "Erreur serveur." : err.message });
});

app.listen(PORT, () => {
  console.log(`NOURU auth service listening on :${PORT}`);
});
