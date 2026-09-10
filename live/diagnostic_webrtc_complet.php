<?php
/**
 * Diagnostic complet du système WebRTC Spectateurs
 */
session_start();
require_once '../admin/inc/config.php';
header('Content-Type: application/json');

$diagnostic = [
    'timestamp' => date('Y-m-d H:i:s'),
    'tests' => []
];

// Test 1: Vérifier les tables
$diagnostic['tests']['tables'] = [
    'name' => 'Vérification des tables MySQL',
    'status' => 'running'
];

$requiredTables = [
    'tbl_webrtc_signals',
    'tbl_webrtc_signaling',
    'tbl_spectator_connections',
    'tbl_ice_candidates',
    'tbl_live_sessions',
    'tbl_intervention_viewers'
];

$existingTables = [];
foreach($requiredTables as $table) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if($stmt->rowCount() > 0) {
            $existingTables[] = $table;
            
            // Compter les enregistrements
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            $diagnostic['tests']['tables']['details'][$table] = [
                'exists' => true,
                'rows' => $count
            ];
        } else {
            $diagnostic['tests']['tables']['details'][$table] = [
                'exists' => false,
                'error' => 'Table manquante'
            ];
        }
    } catch(Exception $e) {
        $diagnostic['tests']['tables']['details'][$table] = [
            'exists' => false,
            'error' => $e->getMessage()
        ];
    }
}

$diagnostic['tests']['tables']['status'] = (count($existingTables) === count($requiredTables)) ? 'passed' : 'failed';
$diagnostic['tests']['tables']['summary'] = count($existingTables) . '/' . count($requiredTables) . ' tables présentes';

// Test 2: Vérifier les fichiers PHP
$diagnostic['tests']['files'] = [
    'name' => 'Vérification des fichiers PHP',
    'status' => 'running'
];

$requiredFiles = [
    'livekite/get_intervention_sdp.php',
    'livekite/send_spectator_answer.php',
    'livekite/send_ice_candidate.php',
    'livekite/webrtc_signal.php',
    'livekite/get_intervention_broadcast.php',
    'livekite/check_webrtc_tables.php'
];

$existingFiles = 0;
foreach($requiredFiles as $file) {
    $fullPath = __DIR__ . '/' . $file;
    $exists = file_exists($fullPath);
    
    $diagnostic['tests']['files']['details'][$file] = [
        'exists' => $exists,
        'size' => $exists ? filesize($fullPath) : 0,
        'writable' => $exists ? is_writable($fullPath) : false
    ];
    
    if($exists) $existingFiles++;
}

$diagnostic['tests']['files']['status'] = ($existingFiles === count($requiredFiles)) ? 'passed' : 'failed';
$diagnostic['tests']['files']['summary'] = $existingFiles . '/' . count($requiredFiles) . ' fichiers présents';

// Test 3: Vérifier les interventions actives
$diagnostic['tests']['active_interventions'] = [
    'name' => 'Sessions d\'intervention actives',
    'status' => 'running'
];

try {
    $stmt = $pdo->query("
        SELECT 
            ls.session_id,
            ls.live_id,
            ls.client_id,
            ls.status,
            ls.started_at,
            TIMESTAMPDIFF(SECOND, ls.started_at, NOW()) as duration_seconds,
            COUNT(DISTINCT iv.viewer_id) as viewer_count
        FROM tbl_live_sessions ls
        LEFT JOIN tbl_intervention_viewers iv ON ls.session_id = iv.session_id
        WHERE ls.status = 'active'
        GROUP BY ls.session_id
        ORDER BY ls.started_at DESC
        LIMIT 5
    ");
    
    $activeSessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $diagnostic['tests']['active_interventions']['count'] = count($activeSessions);
    $diagnostic['tests']['active_interventions']['sessions'] = $activeSessions;
    $diagnostic['tests']['active_interventions']['status'] = 'passed';
    
} catch(Exception $e) {
    $diagnostic['tests']['active_interventions']['status'] = 'failed';
    $diagnostic['tests']['active_interventions']['error'] = $e->getMessage();
}

// Test 4: Vérifier les offres SDP disponibles
$diagnostic['tests']['sdp_offers'] = [
    'name' => 'Offres SDP disponibles pour spectateurs',
    'status' => 'running'
];

try {
    $stmt = $pdo->query("
        SELECT 
            session_id,
            role,
            LENGTH(sdp_offer) as sdp_size,
            sdp_type,
            created_at,
            updated_at
        FROM tbl_webrtc_signaling
        WHERE sdp_offer IS NOT NULL
        ORDER BY created_at DESC
        LIMIT 10
    ");
    
    $offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $diagnostic['tests']['sdp_offers']['count'] = count($offers);
    $diagnostic['tests']['sdp_offers']['offers'] = $offers;
    $diagnostic['tests']['sdp_offers']['status'] = 'passed';
    
} catch(Exception $e) {
    $diagnostic['tests']['sdp_offers']['status'] = 'failed';
    $diagnostic['tests']['sdp_offers']['error'] = $e->getMessage();
}

// Test 5: Vérifier les connexions spectateurs récentes
$diagnostic['tests']['spectator_connections'] = [
    'name' => 'Connexions spectateurs (dernières 24h)',
    'status' => 'running'
];

try {
    $stmt = $pdo->query("
        SELECT 
            sc.session_id,
            sc.spectator_id,
            sc.cust_id,
            c.cust_name,
            sc.sdp_type,
            sc.created_at,
            TIMESTAMPDIFF(SECOND, sc.created_at, NOW()) as ago_seconds
        FROM tbl_spectator_connections sc
        LEFT JOIN tbl_customer c ON sc.cust_id = c.cust_id
        WHERE sc.created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY sc.created_at DESC
        LIMIT 20
    ");
    
    $connections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $diagnostic['tests']['spectator_connections']['count'] = count($connections);
    $diagnostic['tests']['spectator_connections']['connections'] = $connections;
    $diagnostic['tests']['spectator_connections']['status'] = 'passed';
    
} catch(Exception $e) {
    $diagnostic['tests']['spectator_connections']['status'] = 'failed';
    $diagnostic['tests']['spectator_connections']['error'] = $e->getMessage();
}

// Test 6: Vérifier la configuration PHP
$diagnostic['tests']['php_config'] = [
    'name' => 'Configuration PHP',
    'status' => 'passed',
    'details' => [
        'version' => PHP_VERSION,
        'pdo_available' => class_exists('PDO'),
        'json_available' => function_exists('json_encode'),
        'session_started' => session_status() === PHP_SESSION_ACTIVE,
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time')
    ]
];

// Test 7: Statistiques globales
$diagnostic['tests']['statistics'] = [
    'name' => 'Statistiques globales',
    'status' => 'running'
];

try {
    $stats = [];
    
    // Total interventions (24h)
    $stats['interventions_24h'] = $pdo->query("
        SELECT COUNT(*) FROM tbl_live_sessions 
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ")->fetchColumn();
    
    // Total spectateurs uniques (24h)
    $stats['unique_spectators_24h'] = $pdo->query("
        SELECT COUNT(DISTINCT cust_id) FROM tbl_spectator_connections 
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ")->fetchColumn();
    
    // Total ICE candidates (1h)
    $stats['ice_candidates_1h'] = $pdo->query("
        SELECT COUNT(*) FROM tbl_ice_candidates 
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ")->fetchColumn();
    
    // Interventions actives maintenant
    $stats['active_now'] = $pdo->query("
        SELECT COUNT(*) FROM tbl_live_sessions WHERE status = 'active'
    ")->fetchColumn();
    
    $diagnostic['tests']['statistics']['data'] = $stats;
    $diagnostic['tests']['statistics']['status'] = 'passed';
    
} catch(Exception $e) {
    $diagnostic['tests']['statistics']['status'] = 'failed';
    $diagnostic['tests']['statistics']['error'] = $e->getMessage();
}

// Résumé global
$passedTests = 0;
$totalTests = count($diagnostic['tests']);
foreach($diagnostic['tests'] as $test) {
    if($test['status'] === 'passed') $passedTests++;
}

$diagnostic['summary'] = [
    'total_tests' => $totalTests,
    'passed' => $passedTests,
    'failed' => $totalTests - $passedTests,
    'success_rate' => round(($passedTests / $totalTests) * 100, 2) . '%',
    'overall_status' => ($passedTests === $totalTests) ? '✅ Système opérationnel' : '⚠️ Problèmes détectés'
];

echo json_encode($diagnostic, JSON_PRETTY_PRINT);
