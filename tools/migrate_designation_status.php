<?php
/**
 * Migration idempotente para adicionar a coluna `status` na tabela `tbl_designation`.
 * - Adiciona `status VARCHAR(20) NOT NULL DEFAULT 'Active'` caso ainda não exista.
 * - Normaliza registros existentes com status nulo ou vazio para 'Active'.
 * - Compatível com MySQL (produção) e SQLite (local).
 */
require_once __DIR__ . '/../admin/config.php';

echo "=== Iniciando Migration tbl_designation (status) ===\n";

try {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $hasStatus = false;

    if ($driver === 'sqlite') {
        $tableExists = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='tbl_designation'")->fetchColumn();
        if (!$tableExists) {
            echo "[INFO] Tabela tbl_designation não existe neste SQLite local. Nada a migrar localmente.\n";
            exit(0);
        }
        $cols = $pdo->query("PRAGMA table_info(tbl_designation)")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            if (strtolower($col['name'] ?? '') === 'status') {
                $hasStatus = true;
                break;
            }
        }
    } else {
        $cols = $pdo->query("SHOW COLUMNS FROM tbl_designation LIKE 'status'")->fetchAll(PDO::FETCH_ASSOC);
        $hasStatus = count($cols) > 0;
    }

    if (!$hasStatus) {
        if ($driver === 'sqlite') {
            $pdo->exec("ALTER TABLE tbl_designation ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Active'");
        } else {
            $pdo->exec("ALTER TABLE tbl_designation ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Active' AFTER designation_name");
        }
        echo "[OK] Coluna 'status' adicionada em tbl_designation (padrão 'Active').\n";
    } else {
        echo "[SKIP] Coluna 'status' já existe em tbl_designation.\n";
    }

    $affected = $pdo->exec("UPDATE tbl_designation SET status = 'Active' WHERE status IS NULL OR TRIM(status) = ''");
    echo "[OK] Registros normalizados para 'Active': " . (int)$affected . "\n";

    $total = (int)$pdo->query("SELECT COUNT(*) FROM tbl_designation")->fetchColumn();
    echo "[RESUMO] Total de especialidades na tabela: {$total}\n";
} catch (Exception $e) {
    fwrite(STDERR, "[ERRO] " . $e->getMessage() . "\n");
    exit(1);
}
