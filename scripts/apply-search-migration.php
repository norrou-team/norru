<?php
declare(strict_types=1);

/**
 * Applique / vérifie / annule la migration « fondations de la recherche produits ».
 *
 *   php nouru_/app/scripts/apply-search-migration.php            applique (idempotent)
 *   php nouru_/app/scripts/apply-search-migration.php --check    vérifie seulement (lecture seule)
 *   php nouru_/app/scripts/apply-search-migration.php --rollback retour arrière (voir fichier .rollback.sql)
 *
 * Faire une sauvegarde avant : php nouru_/app/scripts/backup-mysql.php
 */
require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';

$dir = dirname(__DIR__) . '/api_php/migrations/';
$mode = in_array('--check', $argv, true) ? 'check' : (in_array('--rollback', $argv, true) ? 'rollback' : 'apply');

/** Découpe un fichier SQL en instructions en respectant « DELIMITER ». */
function split_sql(string $sql): array {
    $out = [];
    $delimiter = ';';
    $buffer = '';
    foreach (preg_split('/\R/', $sql) as $line) {
        $trim = trim($line);
        if ($trim === '' && $buffer === '') continue;
        if (strncmp($trim, '--', 2) === 0 && $buffer === '') continue;
        if (preg_match('/^DELIMITER\s+(\S+)/i', $trim, $m)) { $delimiter = $m[1]; continue; }
        $buffer .= $line . "\n";
        if (substr(rtrim($buffer), -strlen($delimiter)) === $delimiter) {
            $stmt = trim(substr(rtrim($buffer), 0, -strlen($delimiter)));
            if ($stmt !== '') $out[] = $stmt;
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') $out[] = trim($buffer);
    return $out;
}

function run_file(PDO $pdo, string $file): int {
    $errors = 0;
    foreach (split_sql((string)file_get_contents($file)) as $i => $stmt) {
        try {
            $pdo->exec($stmt);
        } catch (PDOException $e) {
            $code = (int)($e->errorInfo[1] ?? 0);
            // Déjà appliqué : colonne / index / table existants → on continue.
            if (in_array($code, [1060, 1061, 1050, 1091], true)) {
                echo "  ~ déjà appliqué (#" . ($i + 1) . ")\n";
                continue;
            }
            $errors++;
            echo "  ! ERREUR instruction #" . ($i + 1) . " : " . $e->getMessage() . "\n    " . substr(preg_replace('/\s+/', ' ', $stmt), 0, 140) . "\n";
        }
    }
    return $errors;
}

function check(PDO $pdo): int {
    $problems = 0;
    $ok = static function (string $label, bool $good, string $detail = '') use (&$problems): void {
        echo ($good ? '  [OK]   ' : '  [MANQUE] ') . $label . ($detail !== '' ? " — $detail" : '') . "\n";
        if (!$good) $problems++;
    };
    $db = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    $col = static function (string $table, string $column) use ($pdo, $db): ?array {
        $st = $pdo->prepare('SELECT column_type, data_type FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?');
        $st->execute([$db, $table, $column]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    };
    $idx = static function (string $table, string $index) use ($pdo, $db): ?string {
        $st = $pdo->prepare('SELECT index_type FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1');
        $st->execute([$db, $table, $index]);
        $r = $st->fetchColumn();
        return $r === false ? null : (string)$r;
    };
    echo "Tables\n";
    foreach (['nouru_product_search_index', 'nouru_search_synonyms', 'nouru_attribute_definitions'] as $t) {
        $n = $pdo->query("SHOW TABLES LIKE '$t'")->fetchColumn();
        $ok($t, (bool)$n, $n ? (string)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn() . ' ligne(s)' : '');
    }
    echo "Colonnes\n";
    foreach (['p_description', 'p_short_description', 'p_feature'] as $c) {
        $info = $col('tbl_product', $c);
        $ok("tbl_product.$c élargie", $info && $info['data_type'] === 'text', $info['column_type'] ?? 'absente');
    }
    foreach (['dedupe_key', 'run_after'] as $c) $ok("tbl_ai_jobs.$c", (bool)$col('tbl_ai_jobs', $c));
    echo "Index\n";
    $ok('tbl_ai_jobs uq_ai_jobs_dedupe (unique)', $idx('tbl_ai_jobs', 'uq_ai_jobs_dedupe') !== null);
    $ok('index FULLTEXT ft_psi_text', $idx('nouru_product_search_index', 'ft_psi_text') === 'FULLTEXT');
    $ok('index FULLTEXT historique idx_search conservé', $idx('tbl_product', 'idx_search') === 'FULLTEXT');
    echo "Déclencheurs\n";
    foreach (['trg_ai_jobs_bi', 'trg_ai_jobs_bu', 'trg_product_search_ai', 'trg_product_search_au', 'trg_product_search_ad',
              'trg_psize_search_ai', 'trg_psize_search_ad', 'trg_pcolor_search_ai', 'trg_pcolor_search_ad',
              'trg_pattr_search_ai', 'trg_pattr_search_au', 'trg_pattr_search_ad', 'trg_paimeta_search_ai', 'trg_paimeta_search_au',
              'trg_tcat_search_au', 'trg_mcat_search_au', 'trg_ecat_search_au'] as $t) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = ? AND trigger_name = ?');
        $st->execute([$db, $t]);
        $ok($t, (int)$st->fetchColumn() === 1);
    }
    echo "Cohérence de la file\n";
    $dups = (int)$pdo->query("SELECT COUNT(*) FROM (SELECT job_type, product_id FROM tbl_ai_jobs WHERE status IN ('queued','retry','processing') GROUP BY job_type, product_id HAVING COUNT(*) > 1) d")->fetchColumn();
    $ok('aucun job ouvert en double', $dups === 0, "$dups doublon(s)");
    return $problems;
}

try {
    echo "Mode : $mode\n";
    if ($mode === 'check') {
        $p = check($pdo);
        echo $p === 0 ? "\nTout est en place.\n" : "\n$p élément(s) manquant(s) : lancez sans option pour appliquer.\n";
        exit($p === 0 ? 0 : 1);
    }
    // Migrations dans l'ordre ; retour arrière dans l'ordre inverse.
    $names = ['2026_10_10_product_search_foundation', '2026_10_10_search_index_v2'];
    if ($mode === 'rollback') $names = array_reverse($names);
    $errors = 0;
    foreach ($names as $name) {
        echo "→ $name" . ($mode === 'rollback' ? ' (retour arrière)' : '') . "
";
        $errors += run_file($pdo, $dir . $name . ($mode === 'rollback' ? '.rollback.sql' : '.sql'));
    }
    echo $errors === 0 ? "Terminé sans erreur.\n" : "Terminé avec $errors erreur(s).\n";
    if ($mode === 'apply') { echo "\nVérification :\n"; $errors += check($pdo); }
    exit($errors === 0 ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, 'Échec : ' . $e->getMessage() . "\n");
    exit(1);
}
