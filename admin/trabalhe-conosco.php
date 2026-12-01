<?php
require_once('header.php');

// 1. Endpoint AJAX: Alternar Status da Vaga
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $id     = (int)($_POST['id'] ?? 0);
    $status = ((int)($_POST['status'] ?? 0) === 1) ? 1 : 0;

    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'ID de vaga inválido.']);
        exit;
    }

    try {
        $statement = $pdo->prepare("UPDATE tbl_trabalhe SET status = ? WHERE id = ?");
        $statement->execute([$status, $id]);
        echo json_encode([
            'status'     => 'success',
            'message'    => $status === 1 ? 'Vaga ativada e visível no site!' : 'Vaga pausada/encerrada com sucesso.',
            'new_status' => $status
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao atualizar status: ' . $e->getMessage()]);
    }
    exit;
}

// 2. Endpoint AJAX: Excluir Vaga com Remoção Segura de Foto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_vaga') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Identificador inválido.']);
        exit;
    }

    try {
        $stmt_find = $pdo->prepare("SELECT foto FROM tbl_trabalhe WHERE id = ? LIMIT 1");
        $stmt_find->execute([$id]);
        $vaga = $stmt_find->fetch(PDO::FETCH_ASSOC);

        if (!$vaga) {
            echo json_encode(['status' => 'error', 'message' => 'Vaga não encontrada no banco de dados.']);
            exit;
        }

        $foto_safe = basename((string)($vaga['foto'] ?? ''));
        if ($foto_safe !== '' && is_file('../assets/uploads/' . $foto_safe)) {
            @unlink('../assets/uploads/' . $foto_safe);
        }

        $stmt_del = $pdo->prepare("DELETE FROM tbl_trabalhe WHERE id = ?");
        $stmt_del->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Vaga removida com sucesso!']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao excluir vaga: ' . $e->getMessage()]);
    }
    exit;
}

// 3. Consulta de Vagas e Indicadores Estatísticos (KPIs)
$vagas = [];
try {
    $statement = $pdo->prepare("SELECT * FROM tbl_trabalhe ORDER BY id DESC");
    $statement->execute();
    $vagas = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$total_vagas    = count($vagas);
$total_ativas   = 0;
$total_inativas = 0;

foreach ($vagas as $v) {
    if ((int)($v['status'] ?? 0) === 1) {
        $total_ativas++;
    } else {
        $total_inativas++;
    }
}

$limparTextoVaga = function ($raw) {
    $spaced = str_ireplace(['<br>', '<br/>', '<br />', '</p>', '</li>', '</h1>', '</h2>', '</h3>', '</div>'], ' ', (string)($raw ?? ''));
    $plain = trim(html_entity_decode(strip_tags($spaced), ENT_QUOTES, 'UTF-8'));
    $plain = preg_replace('/\s+/u', ' ', $plain);
    return ($plain === '0') ? '' : trim($plain);
};
?>

<!-- Cabeçalho da Página -->
<div class="app-content-header pb-2 mb-3 border-bottom">
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="mb-1 fw-bold text-body">
                    <i class="bi bi-briefcase text-primary me-2"></i>Oportunidades &amp; Vagas (Trabalhe Conosco)
                </h3>
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><i class="bi bi-house-door"></i> Início</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Trabalhe Conosco</li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= BASE_URL; ?>trabalhe-conosco.php" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm rounded-pill px-3 shadow-sm" title="Ver vagas públicas no site">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver no Site
                </a>
                <a href="vagas-add.php" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
                    <i class="bi bi-plus-lg me-1"></i> Adicionar Nova Vaga
                </a>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">

        <!-- Mensagens Tradicionais de Sessão (Fallback) -->
        <?php if (!empty($_SESSION['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-xs mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                    <div><?= htmlspecialchars((string)$_SESSION['msg'], ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
            <?php unset($_SESSION['msg']); ?>
        <?php endif; ?>

        <!-- Cards de Indicadores (KPIs) -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="card shadow-sm border-0 rounded-4 border-start border-primary border-4 h-100">
                    <div class="card-body d-flex align-items-center justify-content-between py-3 px-4">
                        <div>
                            <div class="text-body-secondary small text-uppercase fw-bold">Total de Vagas</div>
                            <div class="fs-3 fw-bold text-body mt-1" id="kpiTotal"><?= $total_vagas; ?></div>
                        </div>
                        <div class="p-3 bg-primary-subtle text-primary rounded-circle">
                            <i class="bi bi-briefcase-fill fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-4">
                <div class="card shadow-sm border-0 rounded-4 border-start border-success border-4 h-100">
                    <div class="card-body d-flex align-items-center justify-content-between py-3 px-4">
                        <div>
                            <div class="text-body-secondary small text-uppercase fw-bold">Vagas Abertas (Ativas)</div>
                            <div class="fs-3 fw-bold text-success mt-1" id="kpiAtivas"><?= $total_ativas; ?></div>
                        </div>
                        <div class="p-3 bg-success-subtle text-success rounded-circle">
                            <i class="bi bi-check-circle-fill fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-4">
                <div class="card shadow-sm border-0 rounded-4 border-start border-warning border-4 h-100">
                    <div class="card-body d-flex align-items-center justify-content-between py-3 px-4">
                        <div>
                            <div class="text-body-secondary small text-uppercase fw-bold">Encerradas / Pausadas</div>
                            <div class="fs-3 fw-bold text-warning mt-1" id="kpiInativas"><?= $total_inativas; ?></div>
                        </div>
                        <div class="p-3 bg-warning-subtle text-warning rounded-circle">
                            <i class="bi bi-pause-circle-fill fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela Principal de Vagas -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-body-tertiary py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                <h5 class="card-title fw-bold mb-0 text-body fs-6">
                    <i class="bi bi-person-workspace text-primary me-2"></i>Gerenciar Oportunidades Cadastradas
                </h5>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 210px;">
                        <span class="input-group-text bg-body border-end-0 text-body-secondary"><i class="bi bi-search"></i></span>
                        <input type="search" id="buscaVagas" class="form-control border-start-0" placeholder="Buscar vaga...">
                    </div>
                    <select id="selectPerPageVagas" class="form-select form-select-sm bg-body text-body border" style="width: auto;" aria-label="Vagas por página">
                        <option value="5">5 / pág.</option>
                        <option value="10" selected>10 / pág.</option>
                        <option value="25">25 / pág.</option>
                        <option value="0">Todas</option>
                    </select>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Filtrar por Status">
                        <button type="button" class="btn btn-outline-secondary active filter-btn" data-filter="all">
                            Todas <span class="badge bg-secondary-subtle text-body ms-1" id="filterCountAll"><?= $total_vagas; ?></span>
                        </button>
                        <button type="button" class="btn btn-outline-success filter-btn" data-filter="active">
                            Abertas <span class="badge bg-success-subtle text-success ms-1" id="filterCountActive"><?= $total_ativas; ?></span>
                        </button>
                        <button type="button" class="btn btn-outline-warning filter-btn" data-filter="inactive">
                            Encerradas <span class="badge bg-warning-subtle text-warning ms-1" id="filterCountInactive"><?= $total_inativas; ?></span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="card-body table-responsive p-0">
                <table id="tabelaVagas" class="table table-hover align-middle mb-0 w-100 no-datatable">
                    <thead class="bg-body-tertiary text-body-secondary small text-uppercase">
                        <tr>
                            <th width="55" class="text-center py-3">#</th>
                            <th width="80" class="py-3">Foto</th>
                            <th class="py-3">Título &amp; Resumo</th>
                            <th class="py-3">Local &amp; Carga Horária</th>
                            <th class="py-3">Remuneração &amp; Benefícios</th>
                            <th width="145" class="text-center py-3">Status no Site</th>
                            <th width="135" class="text-center py-3">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($vagas)): ?>
                            <tr class="empty-vagas-row">
                                <td colspan="7" class="text-center py-5 text-body-secondary">
                                    <i class="bi bi-briefcase fs-1 d-block mb-2 opacity-50"></i>
                                    <h6 class="fw-bold mb-1">Nenhuma vaga cadastrada no momento</h6>
                                    <p class="small mb-3">Cadastre oportunidades para exibição na página Trabalhe Conosco do portal.</p>
                                    <a href="vagas-add.php" class="btn btn-primary btn-sm rounded-pill px-3">
                                        <i class="bi bi-plus-lg me-1"></i> Cadastrar Primeira Vaga
                                    </a>
                                </td>
                            </tr>
                        <?php else:
                            $seq = 0;
                            foreach ($vagas as $row):
                                $seq++;
                                $vaga_id   = (int)$row['id'];
                                $is_active = ((int)($row['status'] ?? 0) === 1);

                                $foto_file = basename((string)($row['foto'] ?? ''));
                                $foto_src  = ($foto_file !== '' && is_file('../assets/uploads/' . $foto_file))
                                    ? BASE_URL . 'assets/uploads/' . rawurlencode($foto_file)
                                    : BASE_URL . 'assets/uploads/vagas/sem-foto.gif';

                                $titulo_fmt     = trim((string)($row['titulo'] ?? '')) ?: ('Vaga #' . $vaga_id);
                                $salario_clean  = $limparTextoVaga($row['salario'] ?? '');
                                $local_clean    = $limparTextoVaga($row['local'] ?? '');
                                $carga_clean    = $limparTextoVaga($row['carga'] ?? '');
                                $benef_clean    = $limparTextoVaga($row['beneficios'] ?? '');
                                $req_clean      = $limparTextoVaga($row['requisitos'] ?? '');

                                $salario_fmt = $salario_clean !== '' ? $salario_clean : 'A Combinar';
                                $local_fmt   = $local_clean !== '' ? $local_clean : 'Geral / Presencial';
                                $carga_fmt   = $carga_clean !== '' ? $carga_clean : 'A combinar';

                                $vaga_payload = json_encode([
                                    'id'         => $vaga_id,
                                    'titulo'     => $titulo_fmt,
                                    'local'      => $local_fmt,
                                    'carga'      => $carga_fmt,
                                    'salario'    => $salario_fmt,
                                    'beneficios' => ($benef_clean !== '' && ($row['beneficios'] ?? '') !== '0') ? (string)$row['beneficios'] : '',
                                    'requisitos' => (string)($row['requisitos'] ?? ''),
                                    'foto'       => $foto_src,
                                    'status'     => $is_active ? 'Aberta' : 'Encerrada'
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                        ?>
                            <tr id="tr-vaga-<?= $vaga_id; ?>"
                                data-status="<?= $is_active ? 'active' : 'inactive'; ?>"
                                data-search="<?= htmlspecialchars(mb_strtolower($titulo_fmt . ' ' . $local_fmt . ' ' . $req_clean), ENT_QUOTES, 'UTF-8'); ?>">
                                <td class="text-center text-body-secondary fw-semibold small"><?= $seq; ?></td>

                                <td>
                                    <div class="rounded border bg-body overflow-hidden" style="width: 58px; height: 58px;">
                                        <img src="<?= htmlspecialchars($foto_src, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($titulo_fmt, ENT_QUOTES, 'UTF-8'); ?>" class="w-100 h-100 object-fit-cover">
                                    </div>
                                </td>

                                <td>
                                    <div class="fw-bold text-body mb-1"><?= htmlspecialchars($titulo_fmt, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="small text-body-secondary text-truncate" style="max-width: 300px;" title="<?= htmlspecialchars($req_clean, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?= $req_clean !== '' ? htmlspecialchars(mb_strimwidth($req_clean, 0, 90, '...'), ENT_QUOTES, 'UTF-8') : '<span class="fst-italic">Sem requisitos informados</span>'; ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="small mb-1 text-body text-truncate" style="max-width: 240px;" title="<?= htmlspecialchars($local_fmt, ENT_QUOTES, 'UTF-8'); ?>">
                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i><?= htmlspecialchars(mb_strimwidth($local_fmt, 0, 48, '...'), ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div class="small text-body-secondary text-truncate" style="max-width: 240px;">
                                        <i class="bi bi-clock-fill text-primary me-1"></i><?= htmlspecialchars(mb_strimwidth($carga_fmt, 0, 48, '...'), ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="mb-1">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle small fw-semibold">
                                            <i class="bi bi-cash me-1"></i><?= htmlspecialchars(mb_strimwidth($salario_fmt, 0, 32, '...'), ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </div>
                                    <?php if ($benef_clean !== ''): ?>
                                        <div class="small text-body-secondary text-truncate" style="max-width: 220px;" title="<?= htmlspecialchars($benef_clean, ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="bi bi-gift-fill text-info me-1"></i><?= htmlspecialchars(mb_strimwidth($benef_clean, 0, 35, '...'), ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="small text-body-secondary fst-italic">Sem benefícios informados</div>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex align-items-center justify-content-center gap-2 mb-0" title="Clique para ativar ou encerrar esta vaga">
                                        <input class="form-check-input vaga-status-switch m-0" type="checkbox" role="switch"
                                               data-id="<?= $vaga_id; ?>"
                                               id="switch-vaga-<?= $vaga_id; ?>"
                                               <?= $is_active ? 'checked' : ''; ?>>
                                        <span class="badge <?= $is_active ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle'; ?> rounded-pill small fw-semibold" id="badge-status-<?= $vaga_id; ?>">
                                            <?= $is_active ? 'Aberta' : 'Encerrada'; ?>
                                        </span>
                                    </div>
                                </td>

                                <td class="text-center text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-info btn-view-vaga"
                                                data-vaga="<?= htmlspecialchars((string)$vaga_payload, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-bs-toggle="tooltip"
                                                title="Visualizar detalhes completos">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <a href="vagas-edit.php?id=<?= $vaga_id; ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="Editar vaga">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-vaga"
                                                data-id="<?= $vaga_id; ?>"
                                                data-titulo="<?= htmlspecialchars($titulo_fmt, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-bs-toggle="tooltip"
                                                title="Excluir vaga">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        <tr id="tr-vagas-filter-empty" class="d-none">
                            <td colspan="7" class="text-center py-4 text-body-secondary">
                                <i class="bi bi-search fs-3 d-block mb-1 opacity-50"></i>
                                Nenhuma vaga corresponde ao filtro aplicado.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-body-tertiary py-3 px-4 border-top d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 small text-body-secondary">
                <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2">
                    <span>
                        Exibindo <strong id="vagasContadorInicioFim" class="text-body">0</strong> de <strong id="vagasContadorVisiveis" class="text-body"><?= $total_vagas; ?></strong> vagas
                    </span>
                    <span class="text-body-tertiary d-none d-sm-inline">•</span>
                    <span id="vagasPaginaAtual" class="badge bg-body-secondary text-body border rounded-pill px-2 py-1 fw-semibold">
                        Página 1 de 1
                    </span>
                </div>
                <nav aria-label="Paginação de Vagas">
                    <ul class="pagination pagination-sm mb-0" id="paginacaoVagas"></ul>
                </nav>
            </div>
        </div>

    </div>
</div>

<!-- Modal de Detalhes da Vaga -->
<div class="modal fade" id="modalVagaDetalhes" tabindex="-1" aria-labelledby="modalVagaDetalhesLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0 rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white border-0 py-3">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="modalVagaDetalhesLabel">
                    <i class="bi bi-briefcase-fill"></i> <span id="mvTitulo">Detalhes da Oportunidade</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4 align-items-start">
                    <div class="col-md-4 text-center">
                        <div class="ratio ratio-1x1 rounded-3 overflow-hidden border shadow-xs mb-3 bg-body-tertiary">
                            <img id="mvFoto" src="" alt="Foto da vaga" class="w-100 h-100 object-fit-cover">
                        </div>
                        <div id="mvBadgeStatus" class="mb-2"></div>
                    </div>
                    <div class="col-md-8">
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <div class="p-2 border rounded bg-body-tertiary small">
                                    <span class="text-body-secondary d-block"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Local de Trabalho:</span>
                                    <strong id="mvLocal" class="text-body"></strong>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 border rounded bg-body-tertiary small">
                                    <span class="text-body-secondary d-block"><i class="bi bi-clock-fill text-primary me-1"></i>Carga Horária:</span>
                                    <strong id="mvCarga" class="text-body"></strong>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="p-2 border rounded bg-body-tertiary small">
                                    <span class="text-body-secondary d-block"><i class="bi bi-cash text-success me-1"></i>Remuneração:</span>
                                    <strong id="mvSalario" class="text-body"></strong>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <h6 class="fw-bold text-body border-bottom pb-1"><i class="bi bi-list-check text-primary me-1"></i> Requisitos &amp; Atribuições</h6>
                            <div id="mvRequisitos" class="small text-body-secondary" style="max-height: 180px; overflow-y: auto;"></div>
                        </div>

                        <div class="mb-0">
                            <h6 class="fw-bold text-body border-bottom pb-1"><i class="bi bi-gift-fill text-info me-1"></i> Benefícios Oferecidos</h6>
                            <div id="mvBeneficios" class="small text-body-secondary" style="max-height: 120px; overflow-y: auto;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-body-tertiary border-0 py-2">
                <a href="#" id="mvLinkEditar" class="btn btn-primary btn-sm rounded-pill px-3"><i class="bi bi-pencil-square me-1"></i> Editar Esta Vaga</a>
                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    let currentPage = 1;
    let perPage = 10;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function atualizarKPIs() {
        const rows = document.querySelectorAll('#tabelaVagas tbody tr[data-status]');
        let total = rows.length;
        let ativas = 0;
        let inativas = 0;

        rows.forEach(r => {
            if (r.dataset.status === 'active') ativas++;
            else inativas++;
        });

        const map = {
            kpiTotal: total,
            kpiAtivas: ativas,
            kpiInativas: inativas,
            filterCountAll: total,
            filterCountActive: ativas,
            filterCountInactive: inativas
        };
        Object.keys(map).forEach(id => {
            const el = document.getElementById(id);
            if (el) el.textContent = map[id];
        });
    }

    function renderizarPaginacaoVagas(totalFiltered, totalPages) {
        const ul = document.getElementById('paginacaoVagas');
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
            return `<li class="${liClass}"${ariaCurrent}><button type="button" class="page-link vagas-page-btn" data-page="${page}">${label}</button></li>`;
        };

        let html = '';
        html += createItem('<i class="bi bi-chevron-double-left"></i>', 1, currentPage <= 1, false);
        html += createItem('<i class="bi bi-chevron-left"></i>', currentPage - 1, currentPage <= 1, false);

        const pagesToShow = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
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

    function aplicarFiltrosVagas(resetPage) {
        if (resetPage === true) currentPage = 1;

        const activeBtn = document.querySelector('.filter-btn.active');
        const filter = activeBtn ? activeBtn.dataset.filter : 'all';
        const searchInput = document.getElementById('buscaVagas');
        const term = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const selectPerPage = document.getElementById('selectPerPageVagas');

        if (selectPerPage) {
            perPage = parseInt(selectPerPage.value || '10', 10);
            if (isNaN(perPage)) perPage = 10;
        }

        const allRows = Array.from(document.querySelectorAll('#tabelaVagas tbody tr[data-status]'));
        const matched = [];
        allRows.forEach(tr => {
            const matchStatus = (filter === 'all') || (tr.dataset.status === filter);
            const matchText = !term || (tr.dataset.search || '').includes(term);
            if (matchStatus && matchText) {
                matched.push(tr);
            } else {
                tr.classList.add('d-none');
            }
        });

        const totalFiltered = matched.length;
        const effectivePerPage = perPage > 0 ? perPage : Math.max(1, totalFiltered);
        const totalPages = totalFiltered > 0 ? Math.ceil(totalFiltered / effectivePerPage) : 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = (currentPage - 1) * effectivePerPage;
        const endIdx = startIdx + effectivePerPage;
        matched.forEach((tr, idx) => {
            tr.classList.toggle('d-none', !(idx >= startIdx && idx < endIdx));
        });

        const emptyFilterTr = document.getElementById('tr-vagas-filter-empty');
        if (emptyFilterTr) {
            emptyFilterTr.classList.toggle('d-none', !(allRows.length > 0 && totalFiltered === 0));
        }

        const spanRange = document.getElementById('vagasContadorInicioFim');
        const spanTotal = document.getElementById('vagasContadorVisiveis');
        const spanPag   = document.getElementById('vagasPaginaAtual');
        if (spanTotal) spanTotal.textContent = totalFiltered;
        if (spanRange) {
            spanRange.textContent = totalFiltered === 0
                ? '0'
                : `${startIdx + 1}–${Math.min(endIdx, totalFiltered)}`;
        }
        if (spanPag) spanPag.textContent = `Página ${currentPage} de ${totalPages}`;

        renderizarPaginacaoVagas(totalFiltered, totalPages);
    }

    window.abrirModalVaga = function (data) {
        if (!data) return;
        const modalEl = document.getElementById('modalVagaDetalhes');
        if (!modalEl) return;

        document.getElementById('mvTitulo').textContent = data.titulo || 'Detalhes da Oportunidade';
        document.getElementById('mvFoto').src = data.foto || '';
        document.getElementById('mvLocal').textContent = data.local || 'Presencial / Geral';
        document.getElementById('mvCarga').textContent = data.carga || 'A combinar';
        document.getElementById('mvSalario').textContent = data.salario || 'A combinar';

        document.getElementById('mvRequisitos').innerHTML = data.requisitos || '<em class="text-body-secondary">Nenhum requisito detalhado</em>';
        document.getElementById('mvBeneficios').innerHTML = data.beneficios || '<em class="text-body-secondary">Nenhum benefício informado</em>';

        const badgeBox = document.getElementById('mvBadgeStatus');
        if (badgeBox) {
            badgeBox.innerHTML = (data.status === 'Aberta')
                ? '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Vaga Aberta</span>'
                : '<span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Vaga Encerrada</span>';
        }

        const editLink = document.getElementById('mvLinkEditar');
        if (editLink) editLink.href = 'vagas-edit.php?id=' + encodeURIComponent(data.id || '');

        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    };

    window.__psVagasApply = aplicarFiltrosVagas;
    window.__psVagasSetPage = function (p) {
        currentPage = p;
        aplicarFiltrosVagas(false);
    };
    aplicarFiltrosVagas(true);

    if (window.__psTrabalheBound) return;
    window.__psTrabalheBound = true;

    document.addEventListener('input', function (e) {
        if (e.target.id === 'buscaVagas') {
            if (typeof window.__psVagasApply === 'function') window.__psVagasApply(true);
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.id === 'selectPerPageVagas') {
            if (typeof window.__psVagasApply === 'function') window.__psVagasApply(true);
            return;
        }
        const toggle = e.target.closest('.vaga-status-switch');
        if (!toggle || !document.getElementById('tabelaVagas')) return;

        const vagaId    = toggle.dataset.id;
        const newStatus = toggle.checked ? 1 : 0;
        const badge     = document.getElementById('badge-status-' + vagaId);
        const tr        = document.getElementById('tr-vaga-' + vagaId);

        const formData = new FormData();
        formData.append('action', 'toggle_status');
        formData.append('id', vagaId);
        formData.append('status', newStatus);

        fetch('trabalhe-conosco.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(data => {
            if (data.status === 'success') {
                if (newStatus === 1) {
                    if (badge) {
                        badge.className = 'badge bg-success-subtle text-success border border-success-subtle rounded-pill small fw-semibold';
                        badge.textContent = 'Aberta';
                    }
                    if (tr) tr.dataset.status = 'active';
                    if (window.toastr) toastr.success('Vaga ativada com sucesso!');
                } else {
                    if (badge) {
                        badge.className = 'badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill small fw-semibold';
                        badge.textContent = 'Encerrada';
                    }
                    if (tr) tr.dataset.status = 'inactive';
                    if (window.toastr) toastr.info('Vaga encerrada/pausada.');
                }
                atualizarKPIs();
                aplicarFiltrosVagas();
            } else {
                toggle.checked = !toggle.checked;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Erro ao alterar status', text: data.message || 'Ocorreu um erro no servidor.' });
                }
            }
        })
        .catch(err => {
            console.error(err);
            toggle.checked = !toggle.checked;
            if (window.toastr) toastr.error('Falha de conexão ao atualizar status.');
        });
    });

    document.addEventListener('click', function (e) {
        if (!document.getElementById('tabelaVagas')) return;

        const filterBtn = e.target.closest('.filter-btn');
        if (filterBtn) {
            e.preventDefault();
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            filterBtn.classList.add('active');
            if (typeof window.__psVagasApply === 'function') window.__psVagasApply(true);
            return;
        }

        const pageBtn = e.target.closest('.vagas-page-btn');
        if (pageBtn) {
            e.preventDefault();
            const targetP = parseInt(pageBtn.getAttribute('data-page') || '1', 10);
            if (!isNaN(targetP) && typeof window.__psVagasSetPage === 'function') {
                window.__psVagasSetPage(targetP);
            }
            return;
        }

        const viewBtn = e.target.closest('.btn-view-vaga');
        if (viewBtn) {
            e.preventDefault();
            try {
                const payload = JSON.parse(viewBtn.getAttribute('data-vaga') || '{}');
                window.abrirModalVaga(payload);
            } catch (err) {
                console.error(err);
            }
            return;
        }

        const delBtn = e.target.closest('.btn-delete-vaga');
        if (delBtn) {
            e.preventDefault();
            const vagaId = delBtn.dataset.id;
            const titulo = delBtn.dataset.titulo || 'esta vaga';

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Deseja excluir esta vaga?',
                    html: `Tem certeza que deseja remover <strong>"${escapeHtml(titulo)}"</strong>?<br><span class="text-muted small">Esta ação apagará os dados e imagens da vaga permanentemente.</span>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-trash3 me-1"></i> Sim, excluir!',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true
                }).then(result => {
                    if (!result.isConfirmed) return;

                    const formData = new FormData();
                    formData.append('action', 'delete_vaga');
                    formData.append('id', vagaId);

                    fetch('trabalhe-conosco.php', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData
                    })
                    .then(res => {
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.json();
                    })
                    .then(data => {
                        if (data.status === 'success') {
                            const tr = document.getElementById('tr-vaga-' + vagaId);
                            if (tr) tr.remove();
                            atualizarKPIs();
                            aplicarFiltrosVagas();
                            if (window.toastr) {
                                toastr.success(data.message || 'Vaga removida com sucesso!');
                            }
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Erro ao excluir',
                                text: data.message || 'Não foi possível excluir a vaga.'
                            });
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        Swal.fire({
                            icon: 'error',
                            title: 'Falha de comunicação',
                            text: 'Não foi possível concluir a exclusão.'
                        });
                    });
                });
            }
        }
    });
})();
</script>

<?php require_once('footer.php'); ?>
