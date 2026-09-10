<?php
/**
 * Test de diagnostic pour vérifier la connectivité LiveKit
 * Ouvrir dans le navigateur: http://votre-site.com/live/test_livekit_connection.php
 */

$livekit_host = isset($_POST['host']) ? $_POST['host'] : 'localhost';
$livekit_port = isset($_POST['port']) ? intval($_POST['port']) : 7880;

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>🔍 Test LiveKit Connection</title>
    <style>
        body { font-family: 'Courier New', monospace; background: #1e1e1e; color: #d4d4d4; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: #252526; padding: 20px; border-radius: 8px; }
        h1 { color: #4ec9b0; }
        .test-section { margin: 20px 0; padding: 15px; background: #1e1e1e; border-left: 4px solid #007acc; border-radius: 4px; }
        .success { color: #4ec9b0; }
        .error { color: #f48771; }
        .warning { color: #ce9178; }
        .info { color: #9cdcfe; }
        input, button { padding: 10px; margin: 5px; background: #3e3e42; color: #d4d4d4; border: 1px solid #555; border-radius: 4px; }
        button { cursor: pointer; background: #0e639c; }
        button:hover { background: #1177bb; }
        pre { background: #1e1e1e; padding: 10px; border-radius: 4px; overflow-x: auto; }
        .status-box { padding: 10px; margin: 10px 0; border-radius: 4px; }
        .status-ok { background: #1b4d2e; border: 1px solid #4ec9b0; }
        .status-error { background: #4d1b1b; border: 1px solid #f48771; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔍 Diagnostic LiveKit Connection</h1>
    
    <div class="test-section">
        <h3>📍 Configuration</h3>
        <form method="POST">
            <label>Host/IP:</label>
            <input type="text" name="host" value="<?php echo htmlspecialchars($livekit_host); ?>" placeholder="localhost ou IP">
            
            <label>Port:</label>
            <input type="number" name="port" value="<?php echo $livekit_port; ?>" min="1" max="65535">
            
            <button type="submit">🧪 Test Connection</button>
        </form>
    </div>

    <div class="test-section">
        <h3>🔗 WebSocket Connection Test</h3>
        <p>Server: <code><?php echo htmlspecialchars($livekit_host); ?>:<?php echo $livekit_port; ?></code></p>
        <button onclick="testWebSocket('<?php echo htmlspecialchars($livekit_host); ?>', <?php echo $livekit_port; ?>)">Test WebSocket</button>
        <pre id="ws-result">Cliquez sur "Test WebSocket" pour commencer...</pre>
    </div>

    <div class="test-section">
        <h3>📊 Environment Info</h3>
        <pre id="env-info"></pre>
    </div>

    <div class="test-section">
        <h3>🎥 LiveKit SDK Test</h3>
        <button onclick="testLiveKitSDK()">Load LiveKit SDK</button>
        <pre id="sdk-result">Cliquez sur "Load LiveKit SDK" pour tester...</pre>
    </div>

    <div class="test-section">
        <h3>🧠 JavaScript Console</h3>
        <button onclick="toggleConsole()">📖 Show/Hide Console</button>
        <div id="console-output" style="display: none; background: #1e1e1e; height: 300px; overflow-y: auto; padding: 10px; border: 1px solid #555;"></div>
    </div>
</div>

<script>
// Capture console output
const consoleLogs = [];
const originalLog = console.log;
const originalError = console.error;
const originalWarn = console.warn;

[originalLog, originalError, originalWarn].forEach((originalFn, idx) => {
    const methods = ['log', 'error', 'warn'];
    console[methods[idx]] = function(...args) {
        originalFn.apply(console, args);
        consoleLogs.push(args.join(' '));
        updateConsoleDisplay();
    };
});

function updateConsoleDisplay() {
    const output = document.getElementById('console-output');
    output.innerHTML = consoleLogs.map((log, idx) => {
        const level = log.includes('Error') || log.includes('❌') ? 'error' : 
                      log.includes('Warning') || log.includes('⚠️') ? 'warning' : 'info';
        return `<div class="${level}">[${idx}] ${escapeHtml(log)}</div>`;
    }).join('<br>');
    output.scrollTop = output.scrollHeight;
}

function toggleConsole() {
    const console_el = document.getElementById('console-output');
    console_el.style.display = console_el.style.display === 'none' ? 'block' : 'none';
}

function escapeHtml(text) {
    return text.replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));
}

// Display environment info
function displayEnvironmentInfo() {
    const info = {
        'URL': window.location.href,
        'Origin': window.location.origin,
        'Protocol': window.location.protocol,
        'Hostname': window.location.hostname,
        'User Agent': navigator.userAgent.substring(0, 50),
        'Secure Context (HTTPS)': window.isSecureContext ? '✅ Yes' : '❌ No',
        'WebSocket Support': 'WebSocket' in window ? '✅ Yes' : '❌ No'
    };
    
    let output = '';
    for (const [key, value] of Object.entries(info)) {
        output += `${key}: ${value}\n`;
    }
    document.getElementById('env-info').textContent = output;
}

// Test WebSocket connection
function testWebSocket(host, port) {
    const url = `ws://${host}:${port}`;
    const result = document.getElementById('ws-result');
    result.textContent = `🔄 Connecting to ${url}...\n`;
    
    try {
        const ws = new WebSocket(url);
        
        ws.onopen = () => {
            result.textContent += `✅ Connection opened!\n`;
            result.textContent += `Ready State: ${ws.readyState}\n`;
            ws.close();
        };
        
        ws.onerror = (event) => {
            result.textContent += `❌ Connection error!\n`;
            result.textContent += `Type: ${event.type}\n`;
            result.textContent += `This usually means:\n`;
            result.textContent += `- The server is not running on ${url}\n`;
            result.textContent += `- Firewall is blocking the connection\n`;
            result.textContent += `- The server is not a WebSocket server\n`;
        };
        
        ws.onclose = () => {
            result.textContent += `🔴 Connection closed\n`;
        };
        
        setTimeout(() => {
            if (ws.readyState === WebSocket.CONNECTING) {
                result.textContent += `⏱️ Connection timeout - server may not be responding\n`;
                ws.close();
            }
        }, 5000);
        
    } catch(e) {
        result.textContent += `❌ Error: ${e.message}\n`;
    }
}

// Test LiveKit SDK
function testLiveKitSDK() {
    const result = document.getElementById('sdk-result');
    result.textContent = `🔄 Loading LiveKit SDK...\n`;
    
    // Check if already loaded
    if (window.LivekitClient) {
        result.textContent += `✅ LiveKit already loaded!\n`;
        result.textContent += `Version: ${window.LivekitClient.VERSION || 'Unknown'}\n`;
        return;
    }
    
    const script = document.createElement('script');
    script.src = 'https://unpkg.com/livekit-client@2.17.2/dist/livekit-client.umd.js';
    
    script.onload = () => {
        result.textContent += `✅ Script loaded successfully!\n`;
        if (window.LivekitClient) {
            result.textContent += `✅ window.LivekitClient is available\n`;
            result.textContent += `Available methods: ${Object.keys(window.LivekitClient).slice(0, 5).join(', ')}...\n`;
        } else {
            result.textContent += `❌ window.LivekitClient is NOT available\n`;
        }
    };
    
    script.onerror = (err) => {
        result.textContent += `❌ Script load failed!\n`;
        result.textContent += `Error: ${err}\n`;
        result.textContent += `Check your internet connection and the CDN URL\n`;
    };
    
    document.head.appendChild(script);
}

// Initialize
window.addEventListener('load', () => {
    displayEnvironmentInfo();
    console.log('✅ Diagnostic page loaded');
    console.log('Server URL:', '<?php echo htmlspecialchars($livekit_host); ?>:<?php echo $livekit_port; ?>');
});
</script>
</body>
</html>
