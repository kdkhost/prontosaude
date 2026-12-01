<?php
require_once('header.php');

// ==============================================================================
// ENDPOINTS AJAX: Adicionar, Editar, Excluir e Obter Médicos da Especialidade
// ==============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Limpa qualquer HTML já buffered por header.php antes de emitir JSON puro
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'];

    // 1. Adicionar Nova Especialidade via AJAX
    if ($action === 'add_designation') {
        $name = trim($_POST['designation_name'] ?? '');

        if (empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Informe o nome da especialidade médica.']);
            exit;
        }

        // Verifica duplicidade
        $stmt_check = $pdo->prepare("SELECT designation_id FROM tbl_designation WHERE LOWER(designation_name) = LOWER(?) LIMIT 1");
        $stmt_check->execute([$name]);
        if ($stmt_check->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Já existe uma especialidade cadastrada com este nome.']);
            exit;
        }

        try {
            $stmt_ins = $pdo->prepare("INSERT INTO tbl_designation (designation_name, status) VALUES (?, 'Active')");
            $stmt_ins->execute([$name]);
            $new_id = (int)$pdo->lastInsertId();

            echo json_encode([
                'status'  => 'success',
                'message' => 'Especialidade adicionada com sucesso!',
                'id'      => $new_id,
                'name'    => $name
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Erro ao salvar no banco: ' . $e->getMessage()]);
        }
        exit;
    }

    // 2. Editar Especialidade via AJAX
    if ($action === 'edit_designation') {
        $id   = (int)($_POST['designation_id'] ?? 0);
        $name = trim($_POST['designation_name'] ?? '');

        if ($id <= 0 || empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Dados incompletos para atualização.']);
            exit;
        }

        // Verifica duplicidade com outras especialidades
        $stmt_check = $pdo->prepare("SELECT designation_id FROM tbl_designation WHERE LOWER(designation_name) = LOWER(?) AND designation_id != ? LIMIT 1");
        $stmt_check->execute([$name, $id]);
        if ($stmt_check->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Já existe outra especialidade com este nome.']);
            exit;
        }

        try {
            $stmt_upd = $pdo->prepare("UPDATE tbl_designation SET designation_name = ? WHERE designation_id = ?");
            $stmt_upd->execute([$name, $id]);

            echo json_encode([
                'status'  => 'success',
                'message' => 'Especialidade atualizada com sucesso!',
                'id'      => $id,
                'name'    => $name
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Erro ao atualizar: ' . $e->getMessage()]);
        }
        exit;
    }

    // 3. Excluir Especialidade Segura via AJAX
    if ($action === 'delete_designation') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Identificador de especialidade inválido.']);
            exit;
        }

        // Verifica se existem médicos vinculados a esta especialidade
        $stmt_doc = $pdo->prepare("SELECT COUNT(*) FROM tbl_doctor WHERE designation_id = ?");
        $stmt_doc->execute([$id]);
        $total_medicos = (int)$stmt_doc->fetchColumn();

        if ($total_medicos > 0) {
            echo json_encode([
                'status'  => 'has_dependencies',
                'count'   => $total_medicos,
                'message' => "Não é possível excluir esta especialidade porque existem {$total_medicos} médico(s) vinculado(s) a ela. Realoque ou altere a especialidade desses médicos antes de excluir."
            ]);
            exit;
        }

        try {
            $stmt_del = $pdo->prepare("DELETE FROM tbl_designation WHERE designation_id = ?");
            $stmt_del->execute([$id]);

            echo json_encode([
                'status'  => 'success',
                'message' => 'Especialidade excluída com sucesso!'
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Erro ao excluir especialidade: ' . $e->getMessage()]);
        }
        exit;
    }

    // 4. Obter Médicos Vinculados à Especialidade + Disponíveis para Vínculo
    if ($action === 'get_doctors') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt_docs = $pdo->prepare("SELECT id, name, registro, photo, status, phone FROM tbl_doctor WHERE designation_id = ? ORDER BY name ASC");
        $stmt_docs->execute([$id]);
        $medicos = $stmt_docs->fetchAll(PDO::FETCH_ASSOC);

        $lista_formatada = [];
        foreach ($medicos as $m) {
            $photo_name = trim($m['photo'] ?? '');
            $photo_path = (!empty($photo_name) && file_exists(__DIR__ . '/../assets/uploads/' . $photo_name))
                ? '../assets/uploads/' . $photo_name
                : '../assets/images/sem-foto.gif';

            $lista_formatada[] = [
                'id'       => (int)$m['id'],
                'name'     => htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8'),
                'registro' => htmlspecialchars($m['registro'] ?? 'Sem CRM', ENT_QUOTES, 'UTF-8'),
                'status'   => $m['status'] ?? 'Active',
                'phone'    => htmlspecialchars($m['phone'] ?? '', ENT_QUOTES, 'UTF-8'),
                'photo'    => $photo_path
            ];
        }

        // Médicos que estão em outras especialidades (ou sem especialidade) para vínculo rápido
        $stmt_avail = $pdo->prepare("SELECT doc.id, doc.name, doc.registro, doc.status, d.designation_name
                                     FROM tbl_doctor doc
                                     LEFT JOIN tbl_designation d ON doc.designation_id = d.designation_id
                                     WHERE doc.designation_id IS NULL OR doc.designation_id != ?
                                     ORDER BY doc.name ASC");
        $stmt_avail->execute([$id]);
        $disponiveis = [];
        foreach ($stmt_avail->fetchAll(PDO::FETCH_ASSOC) as $av) {
            $disponiveis[] = [
                'id'          => (int)$av['id'],
                'name'        => $av['name'],
                'registro'    => $av['registro'] ?: 'Sem CRM',
                'status'      => $av['status'] ?? 'Active',
                'current_desig' => $av['designation_name'] ?: 'Sem especialidade'
            ];
        }

        echo json_encode([
            'status'            => 'success',
            'doctors'           => $lista_formatada,
            'available_doctors' => $disponiveis
        ]);
        exit;
    }

    // 5. Vincular Médico Existente à Especialidade via AJAX
    if ($action === 'link_doctor') {
        $designation_id = (int)($_POST['designation_id'] ?? 0);
        $doctor_id      = (int)($_POST['doctor_id'] ?? 0);

        if ($designation_id <= 0 || $doctor_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Selecione um médico válido para vincular.']);
            exit;
        }

        $chkDesig = $pdo->prepare("SELECT designation_name FROM tbl_designation WHERE designation_id = ? LIMIT 1");
        $chkDesig->execute([$designation_id]);
        $desigName = $chkDesig->fetchColumn();

        $chkDoc = $pdo->prepare("SELECT name FROM tbl_doctor WHERE id = ? LIMIT 1");
        $chkDoc->execute([$doctor_id]);
        $docName = $chkDoc->fetchColumn();

        if (!$desigName || !$docName) {
            echo json_encode(['status' => 'error', 'message' => 'Especialidade ou médico não encontrado.']);
            exit;
        }

        try {
            $upd = $pdo->prepare("UPDATE tbl_doctor SET designation_id = ? WHERE id = ?");
            $upd->execute([$designation_id, $doctor_id]);

            echo json_encode([
                'status'  => 'success',
                'message' => "Dr(a). {$docName} vinculado(a) à especialidade {$desigName} com sucesso!"
            ]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Erro ao vincular médico: ' . $e->getMessage()]);
        }
        exit;
    }
}

// ==============================================================================
// CONSULTA PRINCIPAL: Especialidades com Contagem de Médicos e Status
// ==============================================================================
// Garante existência da coluna status caso o ambiente ainda não tenha rodado migration manual
try {
    $drv = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($drv === 'sqlite') {
        $cols = $pdo->query("PRAGMA table_info(tbl_designation)")->fetchAll(PDO::FETCH_ASSOC);
        $hasStatusCol = false;
        foreach ($cols as $c) {
            if (strtolower($c['name'] ?? '') === 'status') {
                $hasStatusCol = true;
                break;
            }
        }
        if (!$hasStatusCol) {
            $pdo->exec("ALTER TABLE tbl_designation ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Active'");
        }
    } else {
        $cols = $pdo->query("SHOW COLUMNS FROM tbl_designation LIKE 'status'")->fetchAll(PDO::FETCH_ASSOC);
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE tbl_designation ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Active' AFTER designation_name");
        }
    }
} catch (Exception $e) {}

$statement = $pdo->prepare("SELECT 
                                d.designation_id,
                                d.designation_name,
                                COALESCE(NULLIF(d.status, ''), 'Active') AS status,
                                COUNT(doc.id) AS total_doctors,
                                SUM(CASE WHEN doc.status = 'Active' THEN 1 ELSE 0 END) AS active_doctors
                            FROM tbl_designation d
                            LEFT JOIN tbl_doctor doc ON d.designation_id = doc.designation_id
                            GROUP BY d.designation_id, d.designation_name, d.status
                            ORDER BY d.designation_name ASC");
$statement->execute();
$designations = $statement->fetchAll(PDO::FETCH_ASSOC);

// Métricas de Indicadores (KPIs)
$total_especialidades = count($designations);
$total_com_medicos    = 0;
$total_sem_medicos    = 0;
$total_medicos_geral  = 0;
$total_ativas         = 0;
$total_inativas       = 0;

foreach ($designations as $desig) {
    $qtd = (int)($desig['total_doctors'] ?? 0);
    $total_medicos_geral += $qtd;
    if ($qtd > 0) {
        $total_com_medicos++;
    } else {
        $total_sem_medicos++;
    }
    if (($desig['status'] ?? 'Active') === 'Active') {
        $total_ativas++;
    } else {
        $total_inativas++;
    }
}
?>

<style>
/* Estilos Customizados e Harmonizados para a Gestão de Especialidades */
.kpi-card {
    border: 1px solid var(--bs-border-color-translucent, rgba(0, 0, 0, 0.06)) !important;
    border-radius: 1rem !important;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    cursor: pointer;
}
.kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 0.65rem 1.4rem rgba(10, 107, 116, 0.1) !important;
    border-color: rgba(10, 107, 116, 0.35) !important;
}
.kpi-icon-circle {
    width: 50px;
    height: 50px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.desig-main-card {
    border: 1px solid var(--bs-border-color-translucent, rgba(0, 0, 0, 0.07)) !important;
    border-radius: 1rem !important;
    overflow: hidden;
}
.desig-toolbar {
    background: var(--bs-tertiary-bg, #f8fafc);
    border-bottom: 1px solid var(--bs-border-color-translucent, rgba(0, 0, 0, 0.08));
}
.desig-search-wrap {
    position: relative;
}
.desig-search-wrap .desig-search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--bs-secondary-color);
    pointer-events: none;
    z-index: 3;
}
.desig-search-wrap .desig-search-input {
    padding-left: 38px !important;
    padding-right: 36px !important;
    height: 38px !important;
    min-height: 38px !important;
    border-radius: 999px !important;
    font-size: 0.875rem !important;
}
.desig-search-wrap .desig-clear-btn {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    width: 26px;
    height: 26px;
    padding: 0;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    z-index: 3;
}
.desig-filter-pill {
    border-radius: 999px !important;
    padding: 0.35rem 0.78rem !important;
    font-size: 0.8rem !important;
    font-weight: 600;
    border: 1px solid var(--bs-border-color) !important;
    background: var(--bs-body-bg);
    color: var(--bs-secondary-color);
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.18s ease;
}
.desig-filter-pill:hover {
    border-color: var(--ps-primary, #0a6b74) !important;
    color: var(--ps-primary, #0a6b74);
    background: rgba(10, 107, 116, 0.06);
}
.desig-filter-pill.active {
    background: var(--ps-primary, #0a6b74) !important;
    border-color: var(--ps-primary, #0a6b74) !important;
    color: #ffffff !important;
    box-shadow: 0 3px 10px rgba(10, 107, 116, 0.25);
}
.desig-filter-pill.active .badge {
    background: rgba(255, 255, 255, 0.22) !important;
    color: #ffffff !important;
}
.table-designation thead th {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    padding-top: 0.85rem;
    padding-bottom: 0.85rem;
    border-bottom: 1px solid var(--bs-border-color);
}
.table-designation tbody td {
    padding-top: 0.85rem;
    padding-bottom: 0.85rem;
    border-bottom-color: var(--bs-border-color-translucent, rgba(0, 0, 0, 0.05));
}
.table-designation tbody tr {
    transition: background-color 0.15s ease-in-out, opacity 0.2s ease;
}
.table-designation tbody tr:hover {
    background-color: rgba(10, 107, 116, 0.035);
}
.table-designation tbody tr[data-status="inactive"] .desig-identity {
    opacity: 0.65;
}
.desig-avatar-icon {
    width: 38px;
    height: 38px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1rem;
}
.badge-count-pill {
    font-size: 0.77rem;
    padding: 0.4rem 0.78rem;
    font-weight: 600;
    letter-spacing: 0.15px;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.btn-view-doctors:hover .badge-count-pill {
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.08);
}
.desig-action-btn {
    width: 32px;
    height: 32px;
    padding: 0 !important;
    border-radius: 8px !important;
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    font-size: 0.88rem;
}
.desig-footer-bar {
    background: var(--bs-tertiary-bg, #f8fafc);
    border-top: 1px solid var(--bs-border-color-translucent, rgba(0, 0, 0, 0.08));
}
.desig-perpage-select {
    height: 32px !important;
    min-height: 32px !important;
    padding: 0.2rem 1.85rem 0.2rem 0.65rem !important;
    border-radius: 8px !important;
    font-size: 0.8rem !important;
    font-weight: 600;
    width: auto !important;
}
.desig-pagination {
    gap: 4px;
}
.desig-pagination .page-link {
    min-width: 32px;
    height: 32px;
    padding: 0 0.6rem;
    border-radius: 8px !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.82rem;
    font-weight: 600;
    border: 1px solid var(--bs-border-color);
    background-color: var(--bs-body-bg);
    color: var(--bs-body-color);
    transition: all 0.16s ease;
    box-shadow: none;
}
.desig-pagination .page-link:hover {
    background-color: rgba(10, 107, 116, 0.1);
    border-color: var(--ps-primary, #0a6b74);
    color: var(--ps-primary, #0a6b74);
}
.desig-pagination .page-item.active .page-link {
    background-color: var(--ps-primary, #0a6b74);
    border-color: var(--ps-primary, #0a6b74);
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(10, 107, 116, 0.28);
}
.desig-pagination .page-item.disabled .page-link {
    opacity: 0.45;
    background-color: transparent;
    cursor: default;
}
.doctor-avatar-sm {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
}
</style>

<!-- Cabeçalho da Página -->
<div class="app-content-header pb-2 mb-3 border-bottom">
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="mb-1 fw-bold text-body">
                    <i class="bi bi-award-fill text-primary me-2"></i>Especialidades Médicas &amp; Designações
                </h3>
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><i class="bi bi-house-door"></i> Início</a></li>
                    <li class="breadcrumb-item"><a href="doctor.php" class="text-decoration-none">Corpo Clínico</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Especialidades</li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="../page.php?slug=medicos" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="tooltip" title="Visualizar página de médicos no portal público">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver no Site
                </a>
                <a href="doctor.php" class="btn btn-outline-primary btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="tooltip" title="Ver todos os médicos cadastrados">
                    <i class="bi bi-people me-1"></i> Médicos
                </a>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddDesignation">
                    <i class="bi bi-plus-lg me-1"></i> Nova Especialidade
                </button>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">

        <!-- Mini Cards de Indicadores (KPIs Interativos) -->
        <div class="row g-3 mb-4">
            <!-- Total de Especialidades -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card shadow-sm h-100 kpi-card kpi-quick-filter" data-filter-target="todos" title="Filtrar: Todas as especialidades">
                    <div class="card-body d-flex align-items-center justify-content-between p-3">
                        <div>
                            <span class="text-uppercase fw-semibold text-body-secondary small d-block mb-1" style="font-size: 0.72rem; letter-spacing: 0.05em;">Especialidades</span>
                            <h3 class="mb-1 fw-bold text-body" id="kpiTotalDesig"><?= $total_especialidades; ?></h3>
                            <span class="text-body-secondary small">
                                <span id="kpiAtivasInline" class="text-success fw-semibold"><?= $total_ativas; ?> ativas</span> · <span id="kpiInativasInline" class="text-danger fw-semibold"><?= $total_inativas; ?> inativas</span>
                            </span>
                        </div>
                        <div class="kpi-icon-circle bg-primary-subtle text-primary">
                            <i class="bi bi-award fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Especialidades com Médicos -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card shadow-sm h-100 kpi-card kpi-quick-filter" data-filter-target="com-medicos" title="Filtrar: Apenas especialidades com médicos">
                    <div class="card-body d-flex align-items-center justify-content-between p-3">
                        <div>
                            <span class="text-uppercase fw-semibold text-body-secondary small d-block mb-1" style="font-size: 0.72rem; letter-spacing: 0.05em;">Com Especialistas</span>
                            <h3 class="mb-1 fw-bold text-success" id="kpiComMedicos"><?= $total_com_medicos; ?></h3>
                            <span class="text-body-secondary small">Áreas com médicos ativos</span>
                        </div>
                        <div class="kpi-icon-circle bg-success-subtle text-success">
                            <i class="bi bi-person-check fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Especialidades Livres / Sem Médicos -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card shadow-sm h-100 kpi-card kpi-quick-filter" data-filter-target="sem-medicos" title="Filtrar: Especialidades disponíveis para vínculo">
                    <div class="card-body d-flex align-items-center justify-content-between p-3">
                        <div>
                            <span class="text-uppercase fw-semibold text-body-secondary small d-block mb-1" style="font-size: 0.72rem; letter-spacing: 0.05em;">Sem Especialista</span>
                            <h3 class="mb-1 fw-bold text-warning" id="kpiSemMedicos"><?= $total_sem_medicos; ?></h3>
                            <span class="text-body-secondary small">Aguardando vínculo clínico</span>
                        </div>
                        <div class="kpi-icon-circle bg-warning-subtle text-warning">
                            <i class="bi bi-person-dash fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Geral de Médicos -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card shadow-sm h-100 kpi-card kpi-quick-filter" data-filter-target="ativas" title="Filtrar: Especialidades ativas no portal">
                    <div class="card-body d-flex align-items-center justify-content-between p-3">
                        <div>
                            <span class="text-uppercase fw-semibold text-body-secondary small d-block mb-1" style="font-size: 0.72rem; letter-spacing: 0.05em;">Corpo Clínico</span>
                            <h3 class="mb-1 fw-bold text-info" id="kpiTotalMedicos"><?= $total_medicos_geral; ?></h3>
                            <span class="text-body-secondary small">Vínculos em especialidades</span>
                        </div>
                        <div class="kpi-icon-circle bg-info-subtle text-info">
                            <i class="bi bi-people fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card da Tabela com Barra de Filtros Rápidos e Paginação Moderna -->
        <div class="card shadow-sm mb-4 desig-main-card">
            <div class="card-header desig-toolbar py-3 px-3 px-md-4">
                <div class="d-flex flex-column flex-xl-row align-items-stretch align-items-xl-center justify-content-between gap-3">
                    <!-- Campo de Busca + Seletor por Página -->
                    <div class="d-flex flex-wrap align-items-center gap-2" style="flex: 1 1 320px; max-width: 460px;">
                        <div class="desig-search-wrap flex-grow-1">
                            <i class="bi bi-search desig-search-icon"></i>
                            <input type="text" id="filtroBuscaEspecialidade" class="form-control bg-body text-body border desig-search-input" placeholder="Buscar especialidade pelo nome...">
                            <button class="btn btn-outline-secondary border-0 desig-clear-btn d-none" type="button" id="btnLimparBusca" title="Limpar pesquisa">
                                <i class="bi bi-x-lg" style="font-size: 0.75rem;"></i>
                            </button>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <label for="selectPerPageDesig" class="mb-0 small fw-semibold text-body-secondary d-none d-sm-inline">Exibir:</label>
                            <select id="selectPerPageDesig" class="form-select form-select-sm bg-body text-body border desig-perpage-select" aria-label="Quantidade de registros por página">
                                <option value="10" selected>10 / pág.</option>
                                <option value="25">25 / pág.</option>
                                <option value="50">50 / pág.</option>
                                <option value="0">Todas</option>
                            </select>
                        </div>
                    </div>

                    <!-- Pílulas de Filtro Rápido -->
                    <div class="d-flex flex-wrap align-items-center justify-content-start justify-content-xl-end gap-2" role="group" aria-label="Filtros Rápidos">
                        <button type="button" class="btn desig-filter-pill active btn-filter" data-filter="todos">
                            <i class="bi bi-grid-fill"></i>
                            <span>Todas</span>
                            <span id="badgeCountTodos" class="badge bg-primary-subtle text-primary rounded-pill"><?= $total_especialidades; ?></span>
                        </button>
                        <button type="button" class="btn desig-filter-pill btn-filter" data-filter="ativas">
                            <i class="bi bi-check-circle-fill text-success"></i>
                            <span>Ativas</span>
                            <span id="badgeCountAtivas" class="badge bg-success-subtle text-success rounded-pill"><?= $total_ativas; ?></span>
                        </button>
                        <button type="button" class="btn desig-filter-pill btn-filter" data-filter="inativas">
                            <i class="bi bi-pause-circle-fill text-danger"></i>
                            <span>Inativas</span>
                            <span id="badgeCountInativas" class="badge bg-danger-subtle text-danger rounded-pill"><?= $total_inativas; ?></span>
                        </button>
                        <button type="button" class="btn desig-filter-pill btn-filter" data-filter="com-medicos">
                            <i class="bi bi-person-check-fill text-info"></i>
                            <span>Com Médicos</span>
                            <span id="badgeCountComMedicos" class="badge bg-info-subtle text-info rounded-pill"><?= $total_com_medicos; ?></span>
                        </button>
                        <button type="button" class="btn desig-filter-pill btn-filter" data-filter="sem-medicos">
                            <i class="bi bi-person-plus-fill text-warning"></i>
                            <span>Sem Médicos</span>
                            <span id="badgeCountSemMedicos" class="badge bg-warning-subtle text-warning rounded-pill"><?= $total_sem_medicos; ?></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabela de Especialidades -->
            <div class="card-body table-responsive p-0">
                <table id="tabelaEspecialidades" class="table table-hover table-designation align-middle mb-0 w-100 no-datatable">
                    <thead class="bg-body-tertiary text-body-secondary text-uppercase">
                        <tr>
                            <th width="64" class="text-center">#</th>
                            <th>Especialidade / Área de Atuação</th>
                            <th width="215" class="text-center">Médicos Vinculados</th>
                            <th width="165" class="text-center">Status (Ativo)</th>
                            <th width="145" class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($designations)): ?>
                            <tr id="tr-empty-state">
                                <td colspan="5" class="text-center py-5 text-body-secondary">
                                    <i class="bi bi-award fs-1 d-block mb-2 text-body-tertiary"></i>
                                    <h6 class="fw-bold mb-1">Nenhuma especialidade cadastrada</h6>
                                    <p class="small mb-3">Cadastre as áreas de atuação médica dos especialistas da clínica.</p>
                                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAddDesignation">
                                        <i class="bi bi-plus-lg me-1"></i> Adicionar Primeira Especialidade
                                    </button>
                                </td>
                            </tr>
                        <?php else: 
                            $seq = 0;
                            foreach ($designations as $row):
                                $seq++;
                                $d_id     = (int)$row['designation_id'];
                                $d_name   = htmlspecialchars($row['designation_name'], ENT_QUOTES, 'UTF-8');
                                $d_status = (($row['status'] ?? 'Active') === 'Active') ? 'Active' : 'Inactive';
                                $is_desig_active = ($d_status === 'Active');
                                $tot_docs = (int)($row['total_doctors'] ?? 0);
                                $act_docs = (int)($row['active_doctors'] ?? 0);
                                $has_docs = ($tot_docs > 0);
                        ?>
                            <tr id="tr-desig-<?= $d_id; ?>" 
                                data-id="<?= $d_id; ?>" 
                                data-name="<?= htmlspecialchars(mb_strtolower($row['designation_name'], 'UTF-8'), ENT_QUOTES, 'UTF-8'); ?>"
                                data-has-doctors="<?= $has_docs ? '1' : '0'; ?>"
                                data-status="<?= $is_desig_active ? 'active' : 'inactive'; ?>">
                                
                                <!-- Número Sequencial -->
                                <td class="text-center text-body-secondary fw-semibold small desig-seq-cell">
                                    <?= $seq; ?>
                                </td>

                                <!-- Nome da Especialidade -->
                                <td>
                                    <div class="d-flex align-items-center gap-3 desig-identity">
                                        <div class="desig-avatar-icon <?= $has_docs ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary'; ?>">
                                            <i class="bi bi-award-fill"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <a href="javascript:void(0)" 
                                               class="fw-bold text-body text-decoration-none fs-6 desig-name-text btn-view-doctors d-inline-block"
                                               data-id="<?= $d_id; ?>"
                                               data-name="<?= $d_name; ?>"
                                               title="Gerenciar médicos desta especialidade">
                                                <?= $d_name; ?>
                                            </a>
                                            <div class="d-flex align-items-center gap-2 mt-0">
                                                <span class="badge bg-body-tertiary text-body-secondary border rounded-pill" style="font-size: 10.5px; font-weight: 600;">ID #<?= $d_id; ?></span>
                                                <?php if ($tot_docs > 0 && $act_docs < $tot_docs): ?>
                                                    <span class="text-body-secondary" style="font-size: 11px;">(<?= $act_docs; ?> ativo<?= $act_docs === 1 ? '' : 's'; ?>)</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Badge de Médicos Vinculados -->
                                <td class="text-center">
                                    <?php if ($tot_docs > 0): ?>
                                        <button type="button" 
                                                class="btn btn-sm p-0 border-0 bg-transparent btn-view-doctors" 
                                                data-id="<?= $d_id; ?>" 
                                                data-name="<?= $d_name; ?>" 
                                                data-bs-toggle="tooltip"
                                                title="Clique para ver ou vincular médicos">
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill badge-count-pill d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-person-check-fill"></i>
                                                <span><?= $tot_docs; ?> <?= $tot_docs === 1 ? 'médico' : 'médicos'; ?></span>
                                                <i class="bi bi-chevron-right ms-1" style="font-size: 9px;"></i>
                                            </span>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" 
                                                class="btn btn-sm p-0 border-0 bg-transparent btn-view-doctors" 
                                                data-id="<?= $d_id; ?>" 
                                                data-name="<?= $d_name; ?>" 
                                                data-bs-toggle="tooltip"
                                                title="Nenhum médico vinculado — clique para vincular ou cadastrar">
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill badge-count-pill d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-person-plus-fill"></i>
                                                <span>Sem vínculo · Vincular</span>
                                            </span>
                                        </button>
                                    <?php endif; ?>
                                </td>

                                <!-- Switch Rápido de Ativação / Desativação -->
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex align-items-center justify-content-center gap-2 mb-0">
                                        <input class="form-check-input pronto-status-switch m-0"
                                               type="checkbox"
                                               role="switch"
                                               aria-label="Ativar ou desativar especialidade <?= $d_name; ?>"
                                               data-entity="designation"
                                               data-id="<?= $d_id; ?>"
                                               data-name="<?= $d_name; ?>"
                                               data-status-type="string"
                                               data-active-text="Ativa"
                                               data-inactive-text="Inativa"
                                               data-badge-target="#badge_desig_<?= $d_id; ?>"
                                               <?= $is_desig_active ? 'checked' : ''; ?>>
                                        <span id="badge_desig_<?= $d_id; ?>" class="badge <?= $is_desig_active ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle'; ?> rounded-pill small status-badge" style="min-width: 58px;">
                                            <?= $is_desig_active ? 'Ativa' : 'Inativa'; ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Botões de Ação -->
                                <td class="text-center text-nowrap">
                                    <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                        <!-- Ver Médicos / Vincular -->
                                        <?php if ($tot_docs > 0): ?>
                                            <button type="button" 
                                                    class="btn btn-outline-info btn-sm desig-action-btn btn-view-doctors" 
                                                    data-id="<?= $d_id; ?>" 
                                                    data-name="<?= $d_name; ?>" 
                                                    data-bs-toggle="tooltip" 
                                                    title="Ver médicos e vínculos desta especialidade">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" 
                                                    class="btn btn-outline-success btn-sm desig-action-btn btn-view-doctors" 
                                                    data-id="<?= $d_id; ?>" 
                                                    data-name="<?= $d_name; ?>" 
                                                    data-bs-toggle="tooltip" 
                                                    title="Vincular médico a esta especialidade">
                                                <i class="bi bi-person-plus"></i>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Editar Especialidade -->
                                        <button type="button" 
                                                class="btn btn-outline-primary btn-sm desig-action-btn btn-edit-desig" 
                                                data-id="<?= $d_id; ?>" 
                                                data-name="<?= $d_name; ?>" 
                                                data-bs-toggle="tooltip" 
                                                title="Editar nome da especialidade">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <!-- Excluir Especialidade -->
                                        <button type="button" 
                                                class="btn btn-outline-danger btn-sm desig-action-btn btn-delete-desig" 
                                                data-id="<?= $d_id; ?>" 
                                                data-name="<?= $d_name; ?>" 
                                                data-total-doctors="<?= $tot_docs; ?>"
                                                data-bs-toggle="tooltip" 
                                                title="Excluir especialidade">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="tr-filter-empty" class="d-none">
                            <td colspan="5" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-search fs-2 d-block mb-2 text-body-tertiary"></i>
                                <h6 class="fw-bold mb-1">Nenhuma especialidade encontrada</h6>
                                <p class="small mb-0">Tente ajustar o termo de pesquisa ou alternar o filtro rápido acima.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Rodapé da Tabela com Paginação Moderna e Resumo -->
            <div class="card-footer desig-footer-bar py-3 px-3 px-md-4 d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 small text-body-secondary">
                <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2">
                    <span>
                        Exibindo <strong id="contadorInicioFim" class="text-body">0</strong> de <strong id="contadorVisiveis" class="text-body"><?= count($designations); ?></strong> especialidades
                    </span>
                    <span class="text-body-tertiary d-none d-sm-inline">•</span>
                    <span id="contadorPaginaAtual" class="badge bg-body-secondary text-body border rounded-pill px-2 py-1 fw-semibold">
                        Página 1 de 1
                    </span>
                </div>
                <nav aria-label="Paginação de Especialidades">
                    <ul class="pagination pagination-sm desig-pagination mb-0" id="paginacaoEspecialidades"></ul>
                </nav>
            </div>
        </div>

    </div>
</div>

<!-- ==============================================================================
     MODAL 1: ADICIONAR NOVA ESPECIALIDADE (AJAX)
     ============================================================================== -->
<div class="modal fade" id="modalAddDesignation" tabindex="-1" aria-labelledby="modalAddDesignationLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-body d-flex align-items-center gap-2" id="modalAddDesignationLabel">
                    <i class="bi bi-award-fill text-primary"></i> Nova Especialidade Médica
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <form id="formAddDesignation" data-ajax="true" data-no-spa="true" class="no-spa" novalidate>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="add_designation_name" class="form-label fw-bold text-body">
                            Nome da Especialidade <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-body-tertiary text-body-secondary border">
                                <i class="bi bi-award"></i>
                            </span>
                            <input type="text" 
                                   class="form-control bg-body text-body border" 
                                   id="add_designation_name" 
                                   name="designation_name" 
                                   required 
                                   autocomplete="off"
                                   placeholder="Ex: Cardiologia, Pediatria, Dermatologia...">
                        </div>
                        <div class="form-text small text-body-secondary mt-1">
                            Esta especialidade ficará disponível no cadastro e na edição de médicos do corpo clínico.
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-body-tertiary border-top py-2 px-4">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 shadow-sm" id="btnSalvarNovaDesig">
                        <i class="bi bi-check-lg me-1"></i> Salvar Especialidade
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================================
     MODAL 2: EDITAR ESPECIALIDADE (AJAX)
     ============================================================================== -->
<div class="modal fade" id="modalEditDesignation" tabindex="-1" aria-labelledby="modalEditDesignationLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-body d-flex align-items-center gap-2" id="modalEditDesignationLabel">
                    <i class="bi bi-pencil-square text-primary"></i> Editar Especialidade Médica
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <form id="formEditDesignation" data-ajax="true" data-no-spa="true" class="no-spa" novalidate>
                <input type="hidden" id="edit_designation_id" name="designation_id" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_designation_name" class="form-label fw-bold text-body">
                            Nome da Especialidade <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-body-tertiary text-body-secondary border">
                                <i class="bi bi-award"></i>
                            </span>
                            <input type="text" 
                                   class="form-control bg-body text-body border" 
                                   id="edit_designation_name" 
                                   name="designation_name" 
                                   required 
                                   autocomplete="off">
                        </div>
                        <div class="form-text small text-body-secondary mt-1">
                            A alteração atualizará automaticamente a exibição em todos os médicos associados.
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-body-tertiary border-top py-2 px-4">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 shadow-sm" id="btnSalvarEditDesig">
                        <i class="bi bi-check-lg me-1"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================================
     MODAL 3: VISUALIZAR MÉDICOS VINCULADOS À ESPECIALIDADE
     ============================================================================== -->
<div class="modal fade" id="modalViewDoctors" tabindex="-1" aria-labelledby="modalViewDoctorsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="bi bi-award-fill"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-body mb-0" id="modalViewDoctorsLabel">Médicos da Especialidade</h5>
                        <small class="text-body-secondary" id="modalViewDoctorsSub">Especialidade Selecionada</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body p-3">
                <!-- Caixa Rápida de Vínculo de Médico Existente -->
                <div class="p-3 mb-3 rounded-3 bg-body-tertiary border">
                    <div class="fw-semibold small text-body mb-2 d-flex align-items-center gap-2">
                        <i class="bi bi-person-plus-fill text-success"></i>
                        <span>Vincular médico já cadastrado a esta especialidade</span>
                    </div>
                    <form id="formLinkDoctorDesig" data-ajax="true" data-no-spa="true" class="no-spa row g-2 align-items-center">
                        <input type="hidden" id="link_designation_id" name="designation_id" value="">
                        <div class="col-12 col-sm-8">
                            <select id="selectLinkDoctor" name="doctor_id" class="form-select form-select-sm bg-body text-body border">
                                <option value="">Carregando médicos disponíveis...</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-4 d-grid">
                            <button type="submit" id="btnConfirmLinkDoctor" class="btn btn-success btn-sm rounded-pill fw-semibold">
                                <i class="bi bi-link-45deg me-1"></i> Vincular Médico
                            </button>
                        </div>
                    </form>
                </div>

                <div id="modalDoctorsLoading" class="text-center py-4">
                    <div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div>
                    <span class="text-body-secondary small">Carregando médicos da especialidade...</span>
                </div>
                <div id="modalDoctorsList" class="d-none">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 no-datatable">
                            <thead class="bg-body-tertiary text-body-secondary small text-uppercase">
                                <tr>
                                    <th width="60">Foto</th>
                                    <th>Nome do Especialista</th>
                                    <th width="140">Registro (CRM)</th>
                                    <th width="110" class="text-center">Status</th>
                                    <th width="100" class="text-center">Ação</th>
                                </tr>
                            </thead>
                            <tbody id="modalDoctorsTableBody">
                                <!-- Preenchido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div id="modalDoctorsEmpty" class="text-center py-4 d-none text-body-secondary">
                    <i class="bi bi-people fs-1 d-block mb-2 text-body-tertiary"></i>
                    <h6 class="fw-bold text-body mb-1">Nenhum médico vinculado no momento</h6>
                    <p class="small mb-0">Selecione um médico já cadastrado acima para vincular a esta especialidade ou clique em <strong>Cadastrar Novo Médico</strong> abaixo.</p>
                </div>
            </div>
            <div class="modal-footer bg-body-tertiary border-top py-2 px-4 d-flex justify-content-between">
                <a href="doctor-add.php" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="btnModalAddDoctorDesig">
                    <i class="bi bi-plus-lg me-1"></i> Cadastrar Novo Médico
                </a>
                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">
                    Fechar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ==============================================================================
     SCRIPTS JAVASCRIPT: Filtros em Tempo Real, AJAX & SweetAlert2 (Compatível com SPA e Reload)
     ============================================================================== -->
<script>
(function () {
    let currentFilterType = 'todos';
    let currentPage = 1;
    let perPage = 10;

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getModalInstance(el) {
        if (!el || typeof bootstrap === 'undefined' || !bootstrap.Modal) return null;
        return bootstrap.Modal.getOrCreateInstance(el);
    }

    function renderizarPaginacao(totalFiltered, totalPages) {
        const ul = document.getElementById('paginacaoEspecialidades');
        if (!ul) return;

        if (totalFiltered === 0 || perPage <= 0 || totalPages <= 1) {
            ul.innerHTML = '';
            return;
        }

        const createItem = (label, page, disabled, active) => {
            const liClass = ['page-item', disabled ? 'disabled' : '', active ? 'active' : ''].filter(Boolean).join(' ');
            const ariaCurrent = active ? ' aria-current="page"' : '';
            if (disabled) {
                return `<li class="${liClass}"><span class="page-link">${label}</span></li>`;
            }
            return `<li class="${liClass}"${ariaCurrent}><button type="button" class="page-link desig-page-btn" data-page="${page}">${label}</button></li>`;
        };

        let html = '';
        html += createItem('<i class="bi bi-chevron-double-left"></i>', 1, currentPage <= 1, false);
        html += createItem('<i class="bi bi-chevron-left"></i>', currentPage - 1, currentPage <= 1, false);

        const delta = 1;
        const pagesToShow = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentPage - delta && p <= currentPage + delta)) {
                pagesToShow.push(p);
            }
        }

        let prevPage = 0;
        pagesToShow.forEach(p => {
            if (prevPage && p - prevPage > 1) {
                html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
            html += createItem(String(p), p, false, p === currentPage);
            prevPage = p;
        });

        html += createItem('<i class="bi bi-chevron-right"></i>', currentPage + 1, currentPage >= totalPages, false);
        html += createItem('<i class="bi bi-chevron-double-right"></i>', totalPages, currentPage >= totalPages, false);
        ul.innerHTML = html;
    }

    function aplicarFiltros(resetPage) {
        if (resetPage === true) {
            currentPage = 1;
        }

        const inputBusca    = document.getElementById('filtroBuscaEspecialidade');
        const btnLimpar     = document.getElementById('btnLimparBusca');
        const tabelaRows    = Array.from(document.querySelectorAll('#tabelaEspecialidades tbody tr[data-name]'));
        const countSpan     = document.getElementById('contadorVisiveis');
        const rangeSpan     = document.getElementById('contadorInicioFim');
        const filterEmptyTr = document.getElementById('tr-filter-empty');
        const selectPerPage = document.getElementById('selectPerPageDesig');

        if (selectPerPage) {
            perPage = parseInt(selectPerPage.value || '10', 10);
            if (isNaN(perPage)) perPage = 10;
        }

        const termo = inputBusca ? inputBusca.value.trim().toLowerCase() : '';

        if (btnLimpar) {
            if (termo.length > 0) {
                btnLimpar.classList.remove('d-none');
            } else {
                btnLimpar.classList.add('d-none');
            }
        }

        const matchedRows = [];
        tabelaRows.forEach(row => {
            const nomeRow   = (row.getAttribute('data-name') || '').toLowerCase();
            const hasDocs   = row.getAttribute('data-has-doctors') === '1';
            const rowStatus = row.getAttribute('data-status') || 'active';

            const matchTexto = (termo === '' || nomeRow.includes(termo));
            let matchTipo    = true;

            if (currentFilterType === 'ativas') {
                matchTipo = (rowStatus === 'active');
            } else if (currentFilterType === 'inativas') {
                matchTipo = (rowStatus === 'inactive');
            } else if (currentFilterType === 'com-medicos') {
                matchTipo = hasDocs;
            } else if (currentFilterType === 'sem-medicos') {
                matchTipo = !hasDocs;
            }

            if (matchTexto && matchTipo) {
                matchedRows.push(row);
            } else {
                row.classList.add('d-none');
            }
        });

        const totalFiltered = matchedRows.length;
        const effectivePerPage = perPage > 0 ? perPage : Math.max(1, totalFiltered);
        const totalPages = totalFiltered > 0 ? Math.ceil(totalFiltered / effectivePerPage) : 1;

        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = (currentPage - 1) * effectivePerPage;
        const endIdx   = startIdx + effectivePerPage;

        matchedRows.forEach((row, idx) => {
            if (idx >= startIdx && idx < endIdx) {
                row.classList.remove('d-none');
            } else {
                row.classList.add('d-none');
            }
        });

        if (filterEmptyTr) {
            if (tabelaRows.length > 0 && totalFiltered === 0) {
                filterEmptyTr.classList.remove('d-none');
            } else {
                filterEmptyTr.classList.add('d-none');
            }
        }

        if (countSpan) countSpan.textContent = totalFiltered;
        if (rangeSpan) {
            if (totalFiltered === 0) {
                rangeSpan.textContent = '0';
            } else {
                const shownStart = startIdx + 1;
                const shownEnd   = Math.min(endIdx, totalFiltered);
                rangeSpan.textContent = `${shownStart}–${shownEnd}`;
            }
        }
        const pageBadge = document.getElementById('contadorPaginaAtual');
        if (pageBadge) {
            pageBadge.textContent = totalFiltered === 0 ? 'Página 0 de 0' : `Página ${currentPage} de ${totalPages}`;
        }

        renderizarPaginacao(totalFiltered, totalPages);
    }

    // Hook chamado automaticamente pelo pronto-switches.js após alternar status via AJAX
    window.updateSummaryCounters = function () {
        const rows = document.querySelectorAll('#tabelaEspecialidades tbody tr[data-status]');
        let ativas = 0;
        let inativas = 0;
        let comMedicos = 0;
        let semMedicos = 0;

        rows.forEach(r => {
            if ((r.getAttribute('data-status') || 'active') === 'active') ativas++;
            else inativas++;
            if (r.getAttribute('data-has-doctors') === '1') comMedicos++;
            else semMedicos++;
        });

        const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        setTxt('badgeCountTodos', rows.length);
        setTxt('badgeCountAtivas', ativas);
        setTxt('badgeCountInativas', inativas);
        setTxt('badgeCountComMedicos', comMedicos);
        setTxt('badgeCountSemMedicos', semMedicos);
        setTxt('kpiTotalDesig', rows.length);
        setTxt('kpiAtivasInline', ativas + ' ativas');
        setTxt('kpiInativasInline', inativas + ' inativas');
        setTxt('kpiComMedicos', comMedicos);
        setTxt('kpiSemMedicos', semMedicos);

        aplicarFiltros(false);
    };

    let activeModalDesigId = '';
    let activeModalDesigName = '';
    let needsRefreshOnModalClose = false;

    function preencherSelectMedicosDisponiveis(availableDoctors) {
        const selectEl = document.getElementById('selectLinkDoctor');
        const btnLink  = document.getElementById('btnConfirmLinkDoctor');
        if (!selectEl) return;

        selectEl.innerHTML = '';
        if (!availableDoctors || availableDoctors.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Todos os médicos já pertencem a esta especialidade';
            selectEl.appendChild(opt);
            selectEl.disabled = true;
            if (btnLink) btnLink.disabled = true;
            return;
        }

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Selecione um médico para vincular...';
        selectEl.appendChild(placeholder);

        availableDoctors.forEach(av => {
            const opt = document.createElement('option');
            opt.value = av.id;
            const statusTxt = av.status === 'Active' ? '' : ' [Inativo]';
            opt.textContent = `${av.name} (${av.current_desig})${statusTxt}`;
            selectEl.appendChild(opt);
        });

        selectEl.disabled = false;
        if (btnLink) btnLink.disabled = false;
    }

    function abrirModalMedicos(id, name) {
        const modalViewDocsEl = document.getElementById('modalViewDoctors');
        const modalTitleSub   = document.getElementById('modalViewDoctorsSub');
        const loadingDocsEl   = document.getElementById('modalDoctorsLoading');
        const listDocsEl      = document.getElementById('modalDoctorsList');
        const emptyDocsEl     = document.getElementById('modalDoctorsEmpty');
        const tbodyDocs       = document.getElementById('modalDoctorsTableBody');
        const inputLinkDesig  = document.getElementById('link_designation_id');
        const btnAddNew       = document.getElementById('btnModalAddDoctorDesig');
        const selectEl        = document.getElementById('selectLinkDoctor');

        if (!modalViewDocsEl) return;
        activeModalDesigId = id;
        activeModalDesigName = name;

        if (modalTitleSub) modalTitleSub.textContent = `Especialidade: ${name}`;
        if (inputLinkDesig) inputLinkDesig.value = id;
        if (btnAddNew) btnAddNew.setAttribute('href', 'doctor-add.php?designation_id=' + encodeURIComponent(id));
        if (selectEl) {
            selectEl.innerHTML = '<option value="">Carregando médicos disponíveis...</option>';
            selectEl.disabled = true;
        }

        if (loadingDocsEl) loadingDocsEl.classList.remove('d-none');
        if (listDocsEl) listDocsEl.classList.add('d-none');
        if (emptyDocsEl) {
            emptyDocsEl.classList.add('d-none');
            emptyDocsEl.innerHTML = '<i class="bi bi-people fs-1 d-block mb-2 text-body-tertiary"></i><h6 class="fw-bold text-body mb-1">Nenhum médico vinculado no momento</h6><p class="small mb-0">Selecione um médico já cadastrado acima para vincular a esta especialidade ou clique em <strong>Cadastrar Novo Médico</strong> abaixo.</p>';
        }
        if (tbodyDocs) tbodyDocs.innerHTML = '';

        const bsModal = getModalInstance(modalViewDocsEl);
        if (bsModal) bsModal.show();

        const formData = new FormData();
        formData.append('action', 'get_doctors');
        formData.append('id', id);

        fetch('designation.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (loadingDocsEl) loadingDocsEl.classList.add('d-none');

            preencherSelectMedicosDisponiveis(data.available_doctors || []);

            if (data.status === 'success' && data.doctors && data.doctors.length > 0) {
                let htmlRows = '';
                data.doctors.forEach(doc => {
                    const isAtivo = (doc.status === 'Active');
                    const statusBadge = isAtivo
                        ? '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small">Ativo</span>'
                        : '<span class="badge bg-secondary-subtle text-body border rounded-pill small">Inativo</span>';

                    htmlRows += `
                        <tr>
                            <td>
                                <img src="${doc.photo}" alt="${doc.name}" class="doctor-avatar-sm border shadow-2xs">
                            </td>
                            <td>
                                <div class="fw-bold text-body">${doc.name}</div>
                                <small class="text-body-secondary">${doc.phone || 'Sem telefone'}</small>
                            </td>
                            <td>
                                <span class="badge bg-body-tertiary text-body border font-monospace">${doc.registro}</span>
                            </td>
                            <td class="text-center">
                                ${statusBadge}
                            </td>
                            <td class="text-center">
                                <a href="doctor-edit.php?id=${doc.id}" class="btn btn-outline-primary btn-sm rounded-pill px-2 py-1" title="Editar médico">
                                    <i class="bi bi-pencil-square me-1"></i>Editar
                                </a>
                            </td>
                        </tr>
                    `;
                });

                if (tbodyDocs) tbodyDocs.innerHTML = htmlRows;
                if (listDocsEl) listDocsEl.classList.remove('d-none');
            } else {
                if (emptyDocsEl) emptyDocsEl.classList.remove('d-none');
            }
        })
        .catch(err => {
            console.error(err);
            if (loadingDocsEl) loadingDocsEl.classList.add('d-none');
            if (emptyDocsEl) {
                emptyDocsEl.innerHTML = '<p class="text-danger small mb-0">Erro ao carregar os médicos da especialidade.</p>';
                emptyDocsEl.classList.remove('d-none');
            }
        });
    }

    function initDesignationPage() {
        currentFilterType = 'todos';
        currentPage = 1;
        perPage = 10;
        aplicarFiltros(true);
    }

    // Registra delegação global apenas uma vez (evita duplicação em navegações SPA)
    if (!window.__psDesignationBound) {
        window.__psDesignationBound = true;

        // Filtro por texto
        document.addEventListener('input', function (e) {
            if (e.target && e.target.id === 'filtroBuscaEspecialidade') {
                aplicarFiltros(true);
            }
        });

        // Seletor de itens por página
        document.addEventListener('change', function (e) {
            if (e.target && e.target.id === 'selectPerPageDesig') {
                aplicarFiltros(true);
            }
        });

        // Cliques em paginação, filtros, limpar busca, ver médicos, editar e excluir
        document.addEventListener('click', function (e) {
            const tabela = document.getElementById('tabelaEspecialidades');
            if (!tabela) return;

            // Troca de página na paginação
            const pageBtn = e.target.closest('.desig-page-btn');
            if (pageBtn) {
                e.preventDefault();
                const targetPage = parseInt(pageBtn.getAttribute('data-page') || '1', 10);
                if (!isNaN(targetPage) && targetPage >= 1) {
                    currentPage = targetPage;
                    aplicarFiltros(false);
                }
                return;
            }

            // Limpar pesquisa
            const btnLimpar = e.target.closest('#btnLimparBusca');
            if (btnLimpar) {
                e.preventDefault();
                const inputBusca = document.getElementById('filtroBuscaEspecialidade');
                if (inputBusca) {
                    inputBusca.value = '';
                    aplicarFiltros(true);
                    inputBusca.focus();
                }
                return;
            }

            // Clique nos cards de KPI para filtrar rápido
            const kpiCard = e.target.closest('.kpi-quick-filter');
            if (kpiCard) {
                const targetFilter = kpiCard.getAttribute('data-filter-target');
                if (targetFilter) {
                    const pill = document.querySelector(`.btn-filter[data-filter="${targetFilter}"]`);
                    if (pill) pill.click();
                }
                return;
            }

            // Filtros rápidos (Todas / Ativas / Inativas / Com Médicos / Sem Médicos)
            const filterBtn = e.target.closest('.btn-filter');
            if (filterBtn) {
                e.preventDefault();
                document.querySelectorAll('.btn-filter').forEach(b => b.classList.remove('active'));
                filterBtn.classList.add('active');
                currentFilterType = filterBtn.getAttribute('data-filter') || 'todos';
                aplicarFiltros(true);
                return;
            }

            // Ver médicos vinculados (botão pill ou ícone de olho)
            const btnView = e.target.closest('.btn-view-doctors');
            if (btnView) {
                e.preventDefault();
                const id = btnView.getAttribute('data-id');
                const name = btnView.getAttribute('data-name') || '';
                abrirModalMedicos(id, name);
                return;
            }

            // Editar especialidade
            const btnEdit = e.target.closest('.btn-edit-desig');
            if (btnEdit) {
                e.preventDefault();
                const id = btnEdit.getAttribute('data-id');
                const name = btnEdit.getAttribute('data-name') || '';
                const modalEditEl = document.getElementById('modalEditDesignation');
                const inputEditId = document.getElementById('edit_designation_id');
                const inputEditNm = document.getElementById('edit_designation_name');

                if (inputEditId && inputEditNm && modalEditEl) {
                    inputEditId.value = id;
                    inputEditNm.value = name;
                    const bsModal = getModalInstance(modalEditEl);
                    if (bsModal) bsModal.show();
                    setTimeout(() => inputEditNm.focus(), 350);
                }
                return;
            }

            // Excluir especialidade
            const btnDel = e.target.closest('.btn-delete-desig');
            if (btnDel) {
                e.preventDefault();
                const id = btnDel.getAttribute('data-id');
                const name = btnDel.getAttribute('data-name') || '';
                const totalDocs = parseInt(btnDel.getAttribute('data-total-doctors') || '0', 10);

                if (totalDocs > 0) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Exclusão Bloqueada',
                            html: `A especialidade <strong>"${escapeHtml(name)}"</strong> possui <strong>${totalDocs} médico(s) vinculado(s)</strong>.<br><br>Para manter a integridade dos dados, altere a especialidade desses médicos antes de excluir.`,
                            confirmButtonText: '<i class="bi bi-people me-1"></i> Ver Médicos Vinculados',
                            showCancelButton: true,
                            cancelButtonText: 'Entendi, fechar',
                            confirmButtonColor: '#0a6b74',
                            cancelButtonColor: '#6c757d'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                abrirModalMedicos(id, name);
                            }
                        });
                    }
                    return;
                }

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'question',
                        title: 'Excluir Especialidade?',
                        html: `Tem certeza de que deseja remover a especialidade <strong>"${escapeHtml(name)}"</strong>?<br><small class="text-body-secondary">Esta ação não poderá ser revertida.</small>`,
                        showCancelButton: true,
                        confirmButtonText: '<i class="bi bi-trash3 me-1"></i> Sim, Excluir',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const formData = new FormData();
                            formData.append('action', 'delete_designation');
                            formData.append('id', id);

                            fetch('designation.php', {
                                method: 'POST',
                                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                body: formData
                            })
                            .then(res => res.json())
                            .then(data => {
                                if (data.status === 'success') {
                                    const tr = document.getElementById('tr-desig-' + id);
                                    if (tr) {
                                        tr.style.transition = 'all 0.35s ease';
                                        tr.style.opacity = '0';
                                        tr.style.transform = 'translateX(20px)';
                                        setTimeout(() => {
                                            tr.remove();
                                            window.updateSummaryCounters();
                                        }, 350);
                                    }

                                    if (typeof toastr !== 'undefined') {
                                        toastr.success(data.message, 'Excluído com Sucesso');
                                    } else {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Excluída!',
                                            text: data.message,
                                            timer: 1400,
                                            showConfirmButton: false
                                        });
                                    }
                                } else if (data.status === 'has_dependencies') {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Atenção',
                                        html: data.message,
                                        confirmButtonColor: '#0a6b74'
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Erro ao Excluir',
                                        text: data.message || 'Não foi possível excluir a especialidade.',
                                        confirmButtonColor: '#0a6b74'
                                    });
                                }
                            })
                            .catch(err => {
                                console.error(err);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Falha de Comunicação',
                                    text: 'Erro ao se comunicar com o servidor.',
                                    confirmButtonColor: '#0a6b74'
                                });
                            });
                        }
                    });
                }
            }
        });

            // Fecha e atualiza contadores da página se houve vínculo novo
        document.addEventListener('hidden.bs.modal', function (e) {
            if (e.target && e.target.id === 'modalViewDoctors' && needsRefreshOnModalClose) {
                needsRefreshOnModalClose = false;
                if (typeof window.loadPageSPA === 'function') {
                    window.loadPageSPA('designation.php', false);
                } else {
                    window.location.reload();
                }
            }
        });

        // Submissão AJAX dos formulários Adicionar / Editar / Vincular Médico
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form) return;

            if (form.id === 'formLinkDoctorDesig') {
                e.preventDefault();
                e.stopPropagation();

                const selectEl   = document.getElementById('selectLinkDoctor');
                const btnLink    = document.getElementById('btnConfirmLinkDoctor');
                const desigId    = document.getElementById('link_designation_id')?.value || activeModalDesigId;
                const doctorId   = selectEl ? selectEl.value : '';

                if (!doctorId) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Selecione um médico',
                            text: 'Escolha um profissional na lista para vincular a esta especialidade.',
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                    return;
                }

                const btnOrig = btnLink ? btnLink.innerHTML : '';
                if (btnLink) {
                    btnLink.disabled = true;
                    btnLink.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Vinculando...';
                }

                const formData = new FormData();
                formData.append('action', 'link_doctor');
                formData.append('designation_id', desigId);
                formData.append('doctor_id', doctorId);

                fetch('designation.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (btnLink) {
                        btnLink.disabled = false;
                        btnLink.innerHTML = btnOrig;
                    }

                    if (data.status === 'success') {
                        needsRefreshOnModalClose = true;
                        if (typeof toastr !== 'undefined') {
                            toastr.success(data.message, 'Vínculo Atualizado');
                        } else if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Médico Vinculado!',
                                text: data.message,
                                timer: 1400,
                                showConfirmButton: false
                            });
                        }
                        abrirModalMedicos(desigId, activeModalDesigName);
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Não foi possível vincular',
                            text: data.message || 'Erro ao atualizar vínculo do médico.',
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    if (btnLink) {
                        btnLink.disabled = false;
                        btnLink.innerHTML = btnOrig;
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Falha de Comunicação',
                            text: 'Erro ao se comunicar com o servidor.',
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                });
                return;
            }

            if (form.id === 'formAddDesignation') {
                e.preventDefault();
                e.stopPropagation();

                const modalAddEl  = document.getElementById('modalAddDesignation');
                const btnSalvar   = document.getElementById('btnSalvarNovaDesig');
                const inputName   = document.getElementById('add_designation_name');
                const nome        = inputName ? inputName.value.trim() : '';

                if (!nome) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Atenção',
                            text: 'Informe o nome da especialidade médica.',
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                    if (inputName) inputName.focus();
                    return;
                }

                const btnOriginal = btnSalvar.innerHTML;
                btnSalvar.disabled = true;
                btnSalvar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Salvando...';

                const formData = new FormData();
                formData.append('action', 'add_designation');
                formData.append('designation_name', nome);

                fetch('designation.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    btnSalvar.disabled = false;
                    btnSalvar.innerHTML = btnOriginal;

                    if (data.status === 'success') {
                        const bsModal = getModalInstance(modalAddEl);
                        if (bsModal) bsModal.hide();
                        form.reset();

                        const recarregar = () => {
                            if (typeof window.loadPageSPA === 'function') {
                                window.loadPageSPA('designation.php', false);
                            } else {
                                window.location.reload();
                            }
                        };

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Especialidade Adicionada!',
                                text: data.message,
                                timer: 1400,
                                showConfirmButton: false
                            }).then(recarregar);
                        } else {
                            recarregar();
                        }
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Não foi possível salvar',
                            text: data.message || 'Erro ao adicionar especialidade.',
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    btnSalvar.disabled = false;
                    btnSalvar.innerHTML = btnOriginal;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Falha de Comunicação',
                            text: 'Erro ao se comunicar com o servidor. Tente novamente.',
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                });
                return;
            }

            if (form.id === 'formEditDesignation') {
                e.preventDefault();
                e.stopPropagation();

                const modalEditEl  = document.getElementById('modalEditDesignation');
                const inputEditId  = document.getElementById('edit_designation_id');
                const inputEditNm  = document.getElementById('edit_designation_name');
                const btnSalvarEd  = document.getElementById('btnSalvarEditDesig');

                const id   = inputEditId ? inputEditId.value : '';
                const nome = inputEditNm ? inputEditNm.value.trim() : '';

                if (!nome) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Atenção',
                            text: 'O nome da especialidade não pode ficar vazio.',
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                    if (inputEditNm) inputEditNm.focus();
                    return;
                }

                const btnOriginal = btnSalvarEd.innerHTML;
                btnSalvarEd.disabled = true;
                btnSalvarEd.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Atualizando...';

                const formData = new FormData();
                formData.append('action', 'edit_designation');
                formData.append('designation_id', id);
                formData.append('designation_name', nome);

                fetch('designation.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    btnSalvarEd.disabled = false;
                    btnSalvarEd.innerHTML = btnOriginal;

                    if (data.status === 'success') {
                        const bsModal = getModalInstance(modalEditEl);
                        if (bsModal) bsModal.hide();

                        const tr = document.getElementById('tr-desig-' + id);
                        if (tr) {
                            const nameSpan = tr.querySelector('.desig-name-text');
                            if (nameSpan) nameSpan.textContent = nome;
                            tr.setAttribute('data-name', nome.toLowerCase());
                            tr.querySelectorAll('[data-name]').forEach(el => el.setAttribute('data-name', nome));
                        }

                        if (typeof toastr !== 'undefined') {
                            toastr.success(data.message, 'Atualizado com Sucesso');
                        } else if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Atualizado!',
                                text: data.message,
                                timer: 1200,
                                showConfirmButton: false
                            });
                        }
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erro ao Atualizar',
                            text: data.message || 'Não foi possível alterar a especialidade.',
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    btnSalvarEd.disabled = false;
                    btnSalvarEd.innerHTML = btnOriginal;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Falha de Comunicação',
                            text: 'Ocorreu um erro ao enviar os dados. Tente novamente.',
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDesignationPage);
    } else {
        initDesignationPage();
    }
})();
</script>

<?php require_once('footer.php'); ?>
