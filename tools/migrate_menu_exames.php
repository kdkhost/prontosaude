<?php
/**
 * Migration idempotente para reorganização do menu principal (tbl_menu).
 * - Atualiza ordem do item Fidelidade para 7 (mantendo registros existentes).
 * - Insere o item Exames na ordem 6 (apontando para servicos.php?tipo=exames) se ainda não existir.
 * - Compatível com MySQL (produção) e SQLite (desenvolvimento local).
 */
require_once __DIR__ . '/../admin/config.php';

echo "=== Iniciando Migration de Menu (Exames) ===\n";

try {
    $pdo->beginTransaction();

    // 1. Atualiza ordem de 'Fidelidade' para abrir espaço para 'Exames' na ordem 6
    $stmtFid = $pdo->prepare("SELECT menu_id, menu_order FROM tbl_menu WHERE menu_parent = 0 AND LOWER(menu_name) = 'fidelidade' LIMIT 1");
    $stmtFid->execute();
    $fid = $stmtFid->fetch(PDO::FETCH_ASSOC);

    if ($fid) {
        if ((int)$fid['menu_order'] < 7) {
            $updFid = $pdo->prepare("UPDATE tbl_menu SET menu_order = 7 WHERE menu_id = ?");
            $updFid->execute([$fid['menu_id']]);
            echo "[OK] Item 'Fidelidade' (ID {$fid['menu_id']}) atualizado para menu_order = 7.\n";
        } else {
            echo "[SKIP] Item 'Fidelidade' já está com menu_order = {$fid['menu_order']}.\n";
        }
    }

    // 2. Verifica se já existe item raiz 'Exames'
    $stmtEx = $pdo->prepare("SELECT menu_id, menu_order, menu_url FROM tbl_menu WHERE menu_parent = 0 AND LOWER(menu_name) = 'exames' ORDER BY menu_id ASC");
    $stmtEx->execute();
    $examesList = $stmtEx->fetchAll(PDO::FETCH_ASSOC);

    if (count($examesList) === 0) {
        $ins = $pdo->prepare("INSERT INTO tbl_menu (menu_type, menu_name, category_or_page_slug, menu_order, menu_parent, menu_url) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->execute(['Other', 'Exames', '', 6, 0, '../servicos.php?tipo=exames']);
        $newId = $pdo->lastInsertId();
        echo "[OK] Item 'Exames' inserido com sucesso (ID {$newId}, menu_order = 6).\n";
    } else {
        $first = $examesList[0];
        $updEx = $pdo->prepare("UPDATE tbl_menu SET menu_type = 'Other', category_or_page_slug = '', menu_order = 6, menu_url = '../servicos.php?tipo=exames' WHERE menu_id = ?");
        $updEx->execute([$first['menu_id']]);
        echo "[SKIP/SYNC] Item 'Exames' (ID {$first['menu_id']}) já existe e foi sincronizado.\n";
    }

    // 3. Remove eventuais duplicatas exatas no mesmo menu_parent por segurança
    $stmtAll = $pdo->query("SELECT menu_id, menu_name, menu_parent FROM tbl_menu ORDER BY menu_order ASC, menu_id ASC");
    $seen = [];
    $dupIds = [];
    foreach ($stmtAll->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $key = (int)$row['menu_parent'] . '|' . mb_strtolower(trim($row['menu_name']), 'UTF-8');
        if (isset($seen[$key])) {
            $dupIds[] = (int)$row['menu_id'];
        } else {
            $seen[$key] = true;
        }
    }
    if (!empty($dupIds)) {
        $in = implode(',', array_map('intval', $dupIds));
        $pdo->exec("DELETE FROM tbl_menu WHERE menu_id IN ({$in})");
        echo "[OK] Removidos registros duplicados em tbl_menu: {$in}\n";
    }

    $pdo->commit();

    echo "\n=== Estrutura Atual de tbl_menu ===\n";
    foreach ($pdo->query("SELECT menu_id, menu_name, menu_type, category_or_page_slug, menu_order, menu_parent, menu_url FROM tbl_menu ORDER BY menu_order ASC, menu_id ASC")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        echo sprintf("#%d | ordem=%d | pai=%d | %s (%s) -> %s\n", $r['menu_id'], $r['menu_order'], $r['menu_parent'], $r['menu_name'], $r['menu_type'], $r['menu_url'] ?: $r['category_or_page_slug']);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "[ERRO] " . $e->getMessage() . "\n");
    exit(1);
}
