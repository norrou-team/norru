<?php
/**
 * Vérification de la base de données pour LiveKit
 * Ouvrir: http://votre-site/live/check_livekit_db.php
 */

// Charger la config
$cfgPath = __DIR__ . '/../boutique/admin_fin/inc/config.php';
if (!file_exists($cfgPath)) {
    die('❌ Config file not found: ' . $cfgPath);
}
require_once $cfgPath;

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>🔍 LiveKit Database Check</title>
    <style>
        body { font-family: 'Courier New', monospace; background: #1e1e1e; color: #d4d4d4; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; }
        .check-section { background: #252526; padding: 20px; margin: 20px 0; border-radius: 8px; border-left: 4px solid #007acc; }
        h2 { color: #4ec9b0; margin-top: 0; }
        .success { color: #4ec9b0; }
        .error { color: #f48771; }
        .warning { color: #ce9178; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; text-align: left; border: 1px solid #555; }
        th { background: #2d2d30; }
        pre { background: #1e1e1e; padding: 10px; overflow-x: auto; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔍 LiveKit Database Diagnostic</h1>

    <div class="check-section">
        <h2>📊 Database Connection</h2>
        <?php
        try {
            $test = $pdo->query("SELECT 1");
            echo '<p class="success">✅ Database connection OK</p>';
            
            // Get database info
            $info = $pdo->query("SELECT DATABASE()")->fetch();
            if ($info) {
                echo '<p>Current database: <strong>' . htmlspecialchars($info[0]) . '</strong></p>';
            }
        } catch(Exception $e) {
            echo '<p class="error">❌ Database connection failed: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
        ?>
    </div>

    <div class="check-section">
        <h2>📋 Table: tbl_live_sessions</h2>
        <?php
        try {
            // Check if table exists
            $result = $pdo->query("SHOW TABLES LIKE 'tbl_live_sessions'");
            $exists = $result->rowCount() > 0;
            
            if ($exists) {
                echo '<p class="success">✅ Table exists</p>';
                
                // Get table structure
                $columns = $pdo->query("DESCRIBE tbl_live_sessions");
                echo '<h3>Table Structure:</h3>';
                echo '<table>';
                echo '<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>';
                while ($col = $columns->fetch(PDO::FETCH_ASSOC)) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($col['Field']) . '</td>';
                    echo '<td>' . htmlspecialchars($col['Type']) . '</td>';
                    echo '<td>' . htmlspecialchars($col['Null']) . '</td>';
                    echo '<td>' . htmlspecialchars($col['Key']) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
                
                // Count records
                $count = $pdo->query("SELECT COUNT(*) as cnt FROM tbl_live_sessions")->fetch()['cnt'];
                echo '<p>Total sessions: <strong>' . $count . '</strong></p>';
                
                // Show recent sessions
                echo '<h3>Recent Sessions:</h3>';
                $recent = $pdo->query("SELECT * FROM tbl_live_sessions ORDER BY created_at DESC LIMIT 5");
                if ($recent->rowCount() > 0) {
                    echo '<table>';
                    echo '<tr><th>session_id</th><th>live_id</th><th>client_id</th><th>status</th><th>created_at</th></tr>';
                    while ($row = $recent->fetch(PDO::FETCH_ASSOC)) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($row['session_id'] ?? 'NULL') . '</td>';
                        echo '<td>' . htmlspecialchars($row['live_id'] ?? 'NULL') . '</td>';
                        echo '<td>' . htmlspecialchars($row['client_id'] ?? 'NULL') . '</td>';
                        echo '<td><strong>' . htmlspecialchars($row['status'] ?? 'NULL') . '</strong></td>';
                        echo '<td>' . htmlspecialchars($row['created_at'] ?? 'NULL') . '</td>';
                        echo '</tr>';
                    }
                    echo '</table>';
                } else {
                    echo '<p class="warning">⚠️ No sessions found in table</p>';
                }
                
            } else {
                echo '<p class="error">❌ Table does not exist!</p>';
                echo '<p>You need to create it. Run:</p>';
                echo '<pre>
CREATE TABLE tbl_live_sessions (
    session_id VARCHAR(100) PRIMARY KEY,
    live_id INT NOT NULL,
    client_id INT NOT NULL,
    provider_id INT,
    room_name VARCHAR(255),
    status VARCHAR(50) DEFAULT "pending",
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ended_at TIMESTAMP NULL,
    KEY (live_id),
    KEY (client_id),
    KEY (status)
);</pre>';
            }
        } catch(Exception $e) {
            echo '<p class="error">❌ Error checking table: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
        ?>
    </div>

    <div class="check-section">
        <h2>📋 Related Tables</h2>
        <?php
        $tables = ['tbl_lives', 'tbl_customer', 'tbl_boutiques', 'tbl_live_chat'];
        foreach ($tables as $table) {
            try {
                $result = $pdo->query("SHOW TABLES LIKE '$table'");
                if ($result->rowCount() > 0) {
                    $count = $pdo->query("SELECT COUNT(*) as cnt FROM $table")->fetch()['cnt'];
                    echo '<p class="success">✅ ' . $table . ' (' . $count . ' records)</p>';
                } else {
                    echo '<p class="warning">⚠️ ' . $table . ' not found</p>';
                }
            } catch(Exception $e) {
                echo '<p class="error">❌ Error checking ' . $table . ': ' . htmlspecialchars($e->getMessage()) . '</p>';
            }
        }
        ?>
    </div>

    <div class="check-section">
        <h2>🧪 Test Data</h2>
        <?php
        // Try to find test data
        try {
            $lives = $pdo->query("SELECT * FROM tbl_lives WHERE status='live' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($lives) {
                echo '<p class="success">✅ Found an active live session</p>';
                echo '<pre>' . json_encode($lives, JSON_PRETTY_PRINT) . '</pre>';
            } else {
                echo '<p class="warning">⚠️ No active live sessions found</p>';
                echo '<p>Create one or set an existing session to status="live"</p>';
            }
        } catch(Exception $e) {
            echo '<p class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
        ?>
    </div>

    <div class="check-section">
        <h2>🔑 Token Generation Test</h2>
        <?php
        // Check if livekit helper exists and test token generation
        $helper_path = __DIR__ . '/../livekite/livekit_helper.php';
        if (file_exists($helper_path)) {
            require_once $helper_path;
            echo '<p class="success">✅ LiveKit helper file found</p>';
            
            try {
                // Try to generate a test token
                $testToken = generateLiveKitToken('test_user_123', 'test_room', LIVEKIT_API_KEY, LIVEKIT_API_SECRET);
                if ($testToken) {
                    echo '<p class="success">✅ Token generation works</p>';
                    echo '<p>Sample token: <pre style="word-break: break-all; white-space: pre-wrap;">' . htmlspecialchars(substr($testToken, 0, 50)) . '...</pre></p>';
                } else {
                    echo '<p class="error">❌ Token generation returned empty</p>';
                }
            } catch(Exception $e) {
                echo '<p class="error">❌ Token generation error: ' . htmlspecialchars($e->getMessage()) . '</p>';
            }
        } else {
            echo '<p class="error">❌ LiveKit helper file not found: ' . $helper_path . '</p>';
        }
        ?>
    </div>

    <div class="check-section">
        <h2>✅ Summary</h2>
        <?php
        $checks = [
            'Database connection' => true,
            'tbl_live_sessions exists' => $exists ?? false,
            'LiveKit helper found' => file_exists($helper_path),
        ];
        
        $all_ok = array_reduce($checks, function($carry, $item) { return $carry && $item; }, true);
        
        if ($all_ok) {
            echo '<p class="success">✅ All database checks passed!</p>';
            echo '<p>Your database is ready for LiveKit integration.</p>';
        } else {
            echo '<p class="warning">⚠️ Some checks failed. Please fix them above.</p>';
        }
        ?>
    </div>
</div>
</body>
</html>
