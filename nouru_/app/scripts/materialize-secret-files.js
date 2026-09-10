const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');

const targets = [
  {
    filePath: path.join(root, 'google-services.json'),
    envKey: 'GOOGLE_SERVICES_JSON_BASE64',
  },
  {
    filePath: path.join(root, 'GoogleService-Info.plist'),
    envKey: 'GOOGLE_SERVICE_INFO_PLIST_BASE64',
  },
  {
    filePath: path.join(root, 'google-services-key.json'),
    envKey: 'GOOGLE_SERVICE_ACCOUNT_JSON_BASE64',
  },
  {
    filePath: path.join(root, 'asc-api-key.p8'),
    envKey: 'EXPO_ASC_API_KEY_P8_BASE64',
  },
];

const results = [];
for (const target of targets) {
  const relativePath = path.relative(root, target.filePath) || path.basename(target.filePath);
  if (fs.existsSync(target.filePath)) {
    results.push({ file: relativePath, status: 'present' });
    continue;
  }

  const encoded = (process.env[target.envKey] || '').trim();
  if (!encoded) {
    results.push({ file: relativePath, status: 'missing-env', envKey: target.envKey });
    continue;
  }

  const buffer = Buffer.from(encoded, 'base64');
  fs.writeFileSync(target.filePath, buffer);
  results.push({ file: relativePath, status: 'written', envKey: target.envKey, bytes: buffer.length });
}

console.log(JSON.stringify({ success: true, files: results }, null, 2));