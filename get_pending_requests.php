<?php
session_start();
header('Content-Type: application/json');
$live_id = isset($_GET['live_id']) ? intval($_GET['live_id']) : null;
if(!$live_id){ echo json_encode(['success'=>false,'error'=>'missing_live_id']); exit; }
try{
    require_once __DIR__ . '/function/function.php';
    $db = bdd_connect();
        // Select the latest request_intervene per customer (avoid older duplicates)
        // Also exclude any request that has already been responded to (intervene_response)
        $sql = "SELECT e1.*, 
                       (SELECT session_id FROM tbl_live_sessions 
                        WHERE live_id = e1.live_id AND client_id = e1.cust_id 
                        AND status IN ('pending','active')
                        LIMIT 1) as session_id
                FROM tbl_live_events e1
                        WHERE e1.live_id = :live_id
                            AND TRIM(LOWER(e1.event_action)) = 'request_intervene'
                            AND NOT EXISTS (
                                    SELECT 1 FROM tbl_live_events e2
                                    WHERE e2.live_id = e1.live_id
                                        AND e2.cust_id = e1.cust_id
                                        AND e2.created_at > e1.created_at
                            )
                            AND NOT EXISTS (
                                    SELECT 1 FROM tbl_live_events r
                                    WHERE r.live_id = e1.live_id
                                        AND (
                                            TRIM(LOWER(r.event_action)) IN ('intervene_response','intervention_refused')
                                            OR LOWER(r.payload) LIKE :resp_like
                                        )
                                        AND r.created_at >= e1.created_at
                                        AND (r.payload LIKE CONCAT('%', COALESCE(e1.cust_id, ''), '%') OR r.payload LIKE CONCAT('%', e1.id, '%'))
                            )
                        ORDER BY e1.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([':live_id'=>$live_id, ':resp_like'=>'%intervene_response%']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'pending'=> $rows]);
    exit;
}catch(Exception $e){ echo json_encode(['success'=>false,'error'=>$e->getMessage()]); }
