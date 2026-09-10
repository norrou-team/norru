const { spawnSync } = require("child_process");

const php = process.env.PHP_BINARY || "php";
const probe = "scripts/checkout_flow_probe.php";
const results = [];
let createdPaymentId = "";

function runStep(name, args = []) {
  const proc = spawnSync(php, [probe, ...args], { encoding: "utf8", cwd: process.cwd() });
  const stdout = (proc.stdout || "").trim();
  const stderr = (proc.stderr || "").trim();
  let json = null;
  try { json = stdout ? JSON.parse(stdout) : null; } catch {}
  const ok = proc.status === 0 && (!json || json.success !== false);
  results.push({ name, ok, status: proc.status, data: json, stderr });
  if (!ok) {
    const details = stderr || stdout || `exit ${proc.status}`;
    throw new Error(`${name} a echoue: ${details}`);
  }
  return json || {};
}

try {
  runStep("seed cart", ["seed"]);
  runStep("quote cart", ["quote"]);
  const order = runStep("create order", ["order"]);
  createdPaymentId = String(order.payment_id || order.order?.payment_id || order.data?.payment_id || "");
  if (!createdPaymentId) throw new Error("payment_id absent apres creation commande");
  const intent = runStep("create MaxiCash intent", ["intent", createdPaymentId]);
  const checkoutUrl = intent.intent?.checkout_url || intent.data?.intent?.checkout_url || "";
  if (!checkoutUrl || !checkoutUrl.includes("nouru_checkout.php")) {
    throw new Error("checkout_url MaxiCash local absent");
  }
  runStep("cleanup", ["cleanup", createdPaymentId]);
  console.log(JSON.stringify({ success: true, payment_id: createdPaymentId, checkout_url: checkoutUrl, steps: results }, null, 2));
} catch (error) {
  if (createdPaymentId) {
    spawnSync(php, [probe, "cleanup", createdPaymentId], { encoding: "utf8", cwd: process.cwd() });
  }
  console.error(JSON.stringify({ success: false, error: error.message, steps: results }, null, 2));
  process.exit(1);
}