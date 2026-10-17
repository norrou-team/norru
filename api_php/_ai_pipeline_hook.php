<?php
/**
 * nouru_/app/api_php/_ai_pipeline_hook.php
 * -----------------------------------------------------------------------------
 * Hook déclenché après la création/mise à jour réussie d'un produit.
 * Rôle :
 *   1) Journaliser l'événement "product_created" dans tbl_system_events.
 *   2) Enfiler un job IA dans tbl_ai_jobs (traité par ai_services.worker).
 *   3) Notifier (best-effort, non bloquant) le micro-service Python si actif.
 *
 * Utilisation depuis publish_product.php (après l'INSERT/UPDATE OK) :
 *
 *     require_once __DIR__ . '/nouru_/app/api_php/_ai_pipeline_hook.php';
 *     nouru_ai_after_publish($pdo, (int)$product_id, (int)$boutique_id, $mode);
 *
 * Ce hook est conçu pour ne JAMAIS faire échouer la publication :
 * toutes les erreurs sont attrapées et journalisées.
 * -----------------------------------------------------------------------------
 */

if (!function_exists('nouru_ai_log_event')) {
    /**
     * Insère un événement système. Ignore l'erreur si la table n'existe pas.
     */
    function nouru_ai_log_event(
        PDO $pdo,
        string $eventType,
        ?int $productId = null,
        ?int $boutiqueId = null,
        string $status = 'info',
        string $message = '',
        ?array $details = null,
        ?int $durationMs = null,
        string $source = 'publish_product'
    ): void {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO tbl_system_events
                    (event_type, product_id, boutique_id, status, message, details,
                     duration_ms, source)
                 VALUES
                    (:event_type, :product_id, :boutique_id, :status, :message, :details,
                     :duration_ms, :source)"
            );
            $stmt->execute([
                ':event_type'  => $eventType,
                ':product_id'  => $productId,
                ':boutique_id' => $boutiqueId,
                ':status'      => $status,
                ':message'     => mb_substr($message, 0, 512),
                ':details'     => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                ':duration_ms' => $durationMs,
                ':source'      => $source,
            ]);
        } catch (Throwable $e) {
            // Table possiblement absente → on n'interrompt pas le flux.
            error_log('[nouru_ai_log_event] ' . $e->getMessage());
        }
    }
}

if (!function_exists('nouru_ai_enqueue_job')) {
    /**
     * Enfile un job d'indexation IA. Retourne l'ID ou 0 en cas d'erreur.
     */
    function nouru_ai_enqueue_job(PDO $pdo, int $productId, string $jobType = 'product_index',
                                  array $payload = []): int {
        try {
            $stmt = $pdo->prepare(
                // Un seul job ouvert par produit et par type (index unique dedupe_key + déclencheur) : un doublon
                // ne fait que rafraîchir la tâche déjà en attente.
                "INSERT INTO tbl_ai_jobs (job_type, product_id, payload)
                 VALUES (:job_type, :product_id, :payload)
                 ON DUPLICATE KEY UPDATE updated_at = NOW()"
            );
            $stmt->execute([
                ':job_type'   => $jobType,
                ':product_id' => $productId,
                ':payload'    => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ]);
            return (int)$pdo->lastInsertId();
        } catch (Throwable $e) {
            error_log('[nouru_ai_enqueue_job] ' . $e->getMessage());
            return 0;
        }
    }
}

if (!function_exists('nouru_ai_notify_service')) {
    /**
     * Notifie l'API Python (best-effort, court timeout, jamais bloquant).
     */
    function nouru_ai_notify_service(int $productId): void {
        $host  = getenv('NOURU_API_HOST') ?: '127.0.0.1';
        $port  = getenv('NOURU_API_PORT') ?: '8088';
        $token = getenv('NOURU_API_TOKEN') ?: '';
        $url   = "http://{$host}:{$port}/enqueue/{$productId}";
        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST            => true,
                CURLOPT_RETURNTRANSFER  => true,
                CURLOPT_TIMEOUT_MS      => 400,    // non bloquant
                CURLOPT_CONNECTTIMEOUT_MS => 200,
                CURLOPT_HTTPHEADER      => array_filter([
                    'Content-Type: application/json',
                    $token ? "X-Api-Token: {$token}" : null,
                ]),
                CURLOPT_POSTFIELDS      => '{}',
            ]);
            curl_exec($ch);
            curl_close($ch);
        } catch (Throwable $e) {
            // ignore
        }
    }
}

if (!function_exists('nouru_ai_safe_folder')) {
    function nouru_ai_safe_folder(string $value, string $fallback = 'boutique'): string {
        $value = trim($value);
        if ($value === '') return $fallback;
        $value = str_replace('\\', '/', $value);
        $value = preg_replace('#/+#', '-', $value);
        $value = preg_replace('/[^@\pL\pN _.-]+/u', '-', $value);
        $value = trim((string)$value, " .-\t\n\r\0\x0B");
        return $value !== '' ? mb_substr($value, 0, 80) : $fallback;
    }
}

if (!function_exists('nouru_ai_sync_product_app_folder')) {
    function nouru_ai_sync_product_app_folder(PDO $pdo, int $productId, int $boutiqueId): void {
        try {
            $b = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id = ? LIMIT 1');
            $b->execute([$boutiqueId]);
            $boutique = $b->fetch(PDO::FETCH_ASSOC) ?: [];
            $boutiqueName = trim((string)($boutique['nom_boutique'] ?? ('b' . $boutiqueId)));

            $p = $pdo->prepare('SELECT * FROM tbl_product WHERE p_id = ? LIMIT 1');
            $p->execute([$productId]);
            $product = $p->fetch(PDO::FETCH_ASSOC) ?: [];
            if (!$product) return;

            $appRoot = dirname(__FILE__, 2);
            $shopFolder = nouru_ai_safe_folder($boutiqueName, 'b' . $boutiqueId);
            $shopRoot = $appRoot . '/src/uploads/boutiques/' . $shopFolder;
            $productRoot = $shopRoot . '/products/' . $productId;
            if (!is_dir($productRoot)) @mkdir($productRoot, 0775, true);
            if (!is_dir($productRoot)) return;

            $boutiquePayload = [
                'boutique_id' => $boutiqueId,
                'nom_boutique' => $boutiqueName,
                'type_boutique' => $boutique['type_boutique'] ?? null,
                'description' => $boutique['description_boutique'] ?? $boutique['description'] ?? '',
                'owner_id' => $boutique['id_proprietaire'] ?? null,
                'synced_at' => date('c'),
            ];
            $productPayload = [
                'product_id' => $productId,
                'boutique_id' => $boutiqueId,
                'nom_boutique' => $product['nom_boutique'] ?? $boutiqueName,
                'name' => $product['p_name'] ?? '',
                'sku' => $product['sku'] ?? '',
                'price' => $product['p_current_price'] ?? null,
                'old_price' => $product['p_old_price'] ?? null,
                'stock' => $product['p_qty'] ?? null,
                'featured_photo' => $product['p_featured_photo'] ?? '',
                'video' => $product['p_video'] ?? '',
                'description' => $product['p_description'] ?? '',
                'features' => $product['p_feature'] ?? '',
                'condition' => $product['p_condition'] ?? '',
                'published_at' => $product['date_publication'] ?? null,
                'synced_at' => date('c'),
            ];

            @file_put_contents($productRoot . '/boutique.json', json_encode($boutiquePayload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            @file_put_contents($productRoot . '/product.json', json_encode($productPayload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            $list = $pdo->prepare('SELECT p_id, p_name, sku, p_current_price, p_old_price, p_qty, p_featured_photo, p_video, date_publication FROM tbl_product WHERE nom_boutique = ? ORDER BY p_id DESC LIMIT 500');
            $list->execute([$boutiqueName]);
            $products = $list->fetchAll(PDO::FETCH_ASSOC) ?: [];
            @file_put_contents($shopRoot . '/products.json', json_encode([
                'boutique' => $boutiquePayload,
                'products' => $products,
                'synced_at' => date('c'),
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } catch (Throwable $e) {
            error_log('[nouru_ai_sync_product_app_folder] ' . $e->getMessage());
        }
    }
}

if (!function_exists('nouru_ai_clear_home_cache')) {
    function nouru_ai_clear_home_cache(PDO $pdo): void {
        try {
            $st = $pdo->prepare('SHOW TABLES LIKE ?');
            $st->execute(['nouru_home_payload_cache']);
            if ($st->fetchColumn()) {
                $pdo->exec('DELETE FROM nouru_home_payload_cache');
            }
        } catch (Throwable $e) {
            error_log('[nouru_ai_clear_home_cache] ' . $e->getMessage());
        }
    }
}

if (!function_exists('nouru_ai_after_publish')) {
    /**
     * Hook principal — à appeler après publish_product.
     *
     * @param PDO    $pdo
     * @param int    $productId
     * @param int    $boutiqueId
     * @param string $mode  "insert" ou "update"
     */
    function nouru_ai_after_publish(PDO $pdo, int $productId, int $boutiqueId,
                                    string $mode = 'insert'): void {
        if ($productId <= 0) return;

        $jobId = nouru_ai_enqueue_job($pdo, $productId, 'product_index', [
            'mode' => $mode,
            'ts'   => date('c'),
        ]);

        nouru_ai_log_event(
            $pdo,
            'product_created',
            $productId,
            $boutiqueId,
            'success',
            'product successfully created and queued for AI indexing',
            ['mode' => $mode, 'job_id' => $jobId]
        );

        // Index de recherche : le déclencheur SQL a déjà mis le produit en file ; on le traite tout de suite (budget court).
        // En cas d'échec, la tâche reste en file et sera réessayée (worker ou prochaine recherche).
        try {
            require_once __DIR__ . '/_product_search.php';
            nouru_search_enqueue($pdo, $productId, $mode === 'update' ? 'updated' : 'created');
            nouru_search_run_jobs($pdo, 3, 0.4);
        } catch (Throwable $e) {
            error_log('[nouru_ai_after_publish/search] ' . $e->getMessage());
        }

        // Notification best-effort du service Python (si tourné en local).
        nouru_ai_sync_product_app_folder($pdo, $productId, $boutiqueId);
        nouru_ai_clear_home_cache($pdo);
        nouru_ai_notify_service($productId);
    }
}
