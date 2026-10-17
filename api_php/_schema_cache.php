<?php
/**
 * Structure de la base (tables et colonnes) lue en UNE requête et gardée 10 min dans un fichier, par base.
 *
 * Les API vérifiaient « cette table / colonne existe-t-elle ? » par des dizaines de SHOW TABLES / SHOW COLUMNS
 * (≈ 5 à 8 ms chacun) à CHAQUE requête. Ces fonctions répondent depuis le cache ; elles renvoient null quand
 * le cache est indisponible (l'appelant fait alors sa vérification habituelle).
 * Après un ALTER TABLE / CREATE TABLE, appeler nouru_schema_forget() pour relire la structure.
 */
if (defined('NOURU_SCHEMA_CACHE')) return;
define('NOURU_SCHEMA_CACHE', true);

function nouru_schema_file(PDO $pdo): string {
    static $files = [];
    $id = spl_object_id($pdo);
    if (!isset($files[$id])) {
        $db = '';
        try { $db = (string)$pdo->query('SELECT DATABASE()')->fetchColumn(); } catch (Throwable $e) {}
        $files[$id] = __DIR__ . '/cache/schema_' . preg_replace('/[^a-z0-9_]/i', '_', $db ?: 'default') . '.json';
    }
    return $files[$id];
}

function nouru_schema(PDO $pdo): ?array {
    static $memo = [];
    $file = nouru_schema_file($pdo);
    if (isset($memo[$file])) return $memo[$file] ?: null;
    if (is_file($file) && time() - (int)@filemtime($file) < 600) {
        $data = json_decode((string)@file_get_contents($file), true);
        if (is_array($data) && !empty($data['t'])) return $memo[$file] = $data;
    }
    $schema = ['t' => [], 'c' => []];
    try {
        foreach ($pdo->query('SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_NUM) as [$t, $c]) {
            $schema['t'][strtolower($t)] = 1;
            $schema['c'][strtolower($t . '.' . $c)] = 1;
        }
    } catch (Throwable $e) {
        return $memo[$file] = null;
    }
    if (!$schema['t']) return $memo[$file] = null;
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0775, true);
    @file_put_contents($file, json_encode($schema), LOCK_EX);
    return $memo[$file] = $schema;
}

function nouru_schema_has_table(PDO $pdo, string $table): ?bool {
    $s = nouru_schema($pdo);
    return $s === null ? null : isset($s['t'][strtolower($table)]);
}

function nouru_schema_has_column(PDO $pdo, string $table, string $column): ?bool {
    $s = nouru_schema($pdo);
    return $s === null ? null : isset($s['c'][strtolower($table . '.' . $column)]);
}

/** À appeler après une modification de structure (ALTER / CREATE TABLE). */
function nouru_schema_forget(PDO $pdo): void {
    @unlink(nouru_schema_file($pdo));
}
