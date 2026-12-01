<?php
/**
 * Migration idempotente para estrutura de Banners Publicitários:
 * - Garante colunas `adv_status` e `adv_title` nas tabelas `tbl_advertisement_home`,
 *   `tbl_advertisement_sidebar` e `tbl_advertisement_category`.
 * - Desativa (`Hide`) apenas os antigos placeholders cinzas de template sem URL para
 *   não exibir blocos de "Advertisement / 750 x 120" no portal até que banners reais sejam enviados.
 * - Compatível com MySQL (produção) e SQLite (local).
 */
require_once __DIR__ . '/../admin/config.php';

echo "=== Iniciando Migration de Publicidades ===\n";

function ensureAdColumn(PDO $pdo, string $table, string $col, string $mysqlDef, string $sqliteDef): void {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $exists = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name=" . $pdo->quote($table))->fetchColumn();
        if (!$exists) {
            return;
        }
        $cols = $pdo->query("PRAGMA table_info({$table})")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            if (strtolower($c['name'] ?? '') === strtolower($col)) {
                return;
            }
        }
        $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$col} {$sqliteDef}");
        echo "[OK] Coluna '{$col}' adicionada em {$table} (SQLite).\n";
    } else {
        $cols = $pdo->query("SHOW COLUMNS FROM {$table} LIKE " . $pdo->quote($col))->fetchAll(PDO::FETCH_ASSOC);
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$col} {$mysqlDef}");
            echo "[OK] Coluna '{$col}' adicionada em {$table} (MySQL).\n";
        } else {
            echo "[SKIP] Coluna '{$col}' já existe em {$table}.\n";
        }
    }
}

try {
    ensureAdColumn($pdo, 'tbl_advertisement_home', 'adv_title', "VARCHAR(150) NULL DEFAULT '' AFTER adv_url", "VARCHAR(150) DEFAULT ''");
    ensureAdColumn($pdo, 'tbl_advertisement_sidebar', 'adv_title', "VARCHAR(150) NULL DEFAULT '' AFTER adv_url", "VARCHAR(150) DEFAULT ''");
    ensureAdColumn($pdo, 'tbl_advertisement_sidebar', 'adv_status', "VARCHAR(20) NOT NULL DEFAULT 'Show' AFTER adv_title", "VARCHAR(20) NOT NULL DEFAULT 'Show'");
    ensureAdColumn($pdo, 'tbl_advertisement_category', 'adv_title', "VARCHAR(150) NULL DEFAULT '' AFTER adv_url", "VARCHAR(150) DEFAULT ''");
    ensureAdColumn($pdo, 'tbl_advertisement_category', 'adv_status', "VARCHAR(20) NOT NULL DEFAULT 'Show' AFTER adv_title", "VARCHAR(20) NOT NULL DEFAULT 'Show'");

    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $uploadsDir = __DIR__ . '/../assets/uploads/';

    foreach (['tbl_advertisement_sidebar', 'tbl_advertisement_category'] as $table) {
        if ($driver === 'sqlite') {
            $hasTable = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name=" . $pdo->quote($table))->fetchColumn();
            if (!$hasTable) continue;
        }
        $rows = $pdo->query("SELECT adv_id, adv_photo, adv_url, adv_status FROM {$table}")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $photo = trim((string)($r['adv_photo'] ?? ''));
            $url   = trim((string)($r['adv_url'] ?? ''));
            $path  = $uploadsDir . $photo;
            $isPlaceholder = ($url === '' && $photo !== '' && (
                strpos($photo, 'adv-category-') === 0 || strpos($photo, 'advertisement-sidebar-') === 0
            ) && (!file_exists($path) || @filesize($path) < 3000));

            if ($isPlaceholder) {
                $upd = $pdo->prepare("UPDATE {$table} SET adv_status = 'Hide' WHERE adv_id = ?");
                $upd->execute([$r['adv_id']]);
                echo "[INFO] Placeholder legado {$table} #{$r['adv_id']} ({$photo}) marcado como 'Hide'.\n";
            } elseif (empty($r['adv_status'])) {
                $upd = $pdo->prepare("UPDATE {$table} SET adv_status = 'Show' WHERE adv_id = ?");
                $upd->execute([$r['adv_id']]);
            }
        }
    }

    // Garante títulos padrão amigáveis para os banners da Home
    $homeExists = ($driver !== 'sqlite') || (bool)$pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='tbl_advertisement_home'")->fetchColumn();
    if ($homeExists) {
        $pdo->exec("UPDATE tbl_advertisement_home SET adv_title = 'Abertura de Prontuário Online' WHERE adv_id = 1 AND (adv_title IS NULL OR TRIM(adv_title) = '')");
        $pdo->exec("UPDATE tbl_advertisement_home SET adv_title = 'Fale Conosco Pronto Saúde' WHERE adv_id = 2 AND (adv_title IS NULL OR TRIM(adv_title) = '')");
    }

    echo "=== Migration de Publicidades concluída com sucesso! ===\n";
} catch (Exception $e) {
    fwrite(STDERR, "[ERRO] " . $e->getMessage() . "\n");
    exit(1);
}
