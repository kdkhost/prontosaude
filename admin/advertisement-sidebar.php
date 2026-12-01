<?php
require_once('header.php');
require_once(__DIR__ . '/inc/advertisement_admin_helper.php');

pronto_adv_ensure_columns($pdo, 'tbl_advertisement_sidebar');

// Endpoint AJAX para exclusão rápida e segura
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_sidebar_ad') {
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
        $st = $pdo->prepare("SELECT adv_photo FROM tbl_advertisement_sidebar WHERE adv_id = ? LIMIT 1");
        $st->execute([$id]);
        $photo = (string)$st->fetchColumn();

        if ($photo !== '') {
            pronto_adv_delete_file($photo);
        }

        $del = $pdo->prepare("DELETE FROM tbl_advertisement_sidebar WHERE adv_id = ?");
        $del->execute([$id]);

        echo json_encode(['status' => 'success', 'message' => 'Banner lateral removido com sucesso!']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao excluir banner: ' . $e->getMessage()]);
    }
    exit;
}

$ads = [];
try {
    $ads = $pdo->query("SELECT * FROM tbl_advertisement_sidebar ORDER BY adv_id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$total_ads   = count($ads);
$total_show  = 0;
$total_hide  = 0;
$total_top   = 0;
$total_bot   = 0;

foreach ($ads as $ad) {
    $st = (($ad['adv_status'] ?? 'Show') === 'Hide') ? 'Hide' : 'Show';
    if ($st === 'Show') $total_show++;
    else $total_hide++;

    if (($ad['adv_location'] ?? '') === 'Sidebar Top') $total_top++;
    else $total_bot++;
}
?>

<div class="app-content-header pb-2 mb-3 border-bottom">
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="mb-1 fw-bold text-body">
                    <i class="bi bi-layout-sidebar-inset text-primary me-2"></i>Banners Publicitários (Barra Lateral)
                </h3>
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><i class="bi bi-house-door"></i> Início</a></li>
                    <li class="breadcrumb-item"><a href="advertisement-home.php" class="text-decoration-none">Publicidades</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Barra Lateral</li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="../page.php?slug=blog" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm rounded-pill px-3 shadow-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver Sidebar no Blog
                </a>
                <a href="advertisement-sidebar-add.php" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
                    <i class="bi bi-plus-lg me-1"></i> Novo Banner Lateral
                </a>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <!-- KPIs -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="small text-uppercase fw-semibold text-body-secondary d-block mb-1" style="font-size: 0.72rem;">Total Cadastrado</span>
                            <h3 class="mb-0 fw-bold text-body" id="kpiSidebarTotal"><?= $total_ads; ?></h3>
                        </div>
                        <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-images fs-5"></i>
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="small text-uppercase fw-semibold text-body-secondary d-block mb-1" style="font-size: 0.72rem;">Exibindo no Site</span>
                            <h3 class="mb-0 fw-bold text-success" id="kpiSidebarShow"><?= $total_show; ?></h3>
                        </div>
                        <span class="rounded-3 bg-success-subtle text-success d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-eye fs-5"></i>
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="small text-uppercase fw-semibold text-body-secondary d-block mb-1" style="font-size: 0.72rem;">Ocultos / Pausados</span>
                            <h3 class="mb-0 fw-bold text-danger" id="kpiSidebarHide"><?= $total_hide; ?></h3>
                        </div>
                        <span class="rounded-3 bg-danger-subtle text-danger d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-eye-slash fs-5"></i>
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="small text-uppercase fw-semibold text-body-secondary d-block mb-1" style="font-size: 0.72rem;">Posições</span>
                            <div class="small fw-semibold text-body">Topo: <span class="text-info"><?= $total_top; ?></span> · Base: <span class="text-primary"><?= $total_bot; ?></span></div>
                        </div>
                        <span class="rounded-3 bg-info-subtle text-info d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-layout-sidebar fs-5"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-body-tertiary py-3 px-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h5 class="card-title fw-bold mb-0 text-body fs-6">
                    <i class="bi bi-list-ul text-primary me-2"></i>Listagem da Barra Lateral (Blog, Notícias &amp; Categorias)
                </h5>
                <div class="d-flex flex-wrap gap-1">
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill active btn-sb-filter" data-filter="all">Todos</button>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill btn-sb-filter" data-filter="top">Sidebar Top</button>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill btn-sb-filter" data-filter="bottom">Sidebar Bottom</button>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill btn-sb-filter" data-filter="show">Ativos</button>
                </div>
            </div>

            <div class="card-body table-responsive p-0">
                <table id="tabelaSidebarAds" class="table table-hover align-middle mb-0 w-100 no-datatable">
                    <thead class="bg-body-tertiary text-body-secondary small text-uppercase">
                        <tr>
                            <th width="60" class="text-center py-3">#</th>
                            <th width="160" class="py-3">Prévia</th>
                            <th class="py-3">Título &amp; Link de Destino</th>
                            <th width="150" class="text-center py-3">Posição</th>
                            <th width="160" class="text-center py-3">Status no Site</th>
                            <th width="120" class="text-center py-3">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ads)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-body-secondary">
                                    <i class="bi bi-images fs-1 d-block mb-2 opacity-50"></i>
                                    <h6 class="fw-bold mb-1">Nenhum banner lateral cadastrado</h6>
                                    <p class="small mb-3">Adicione banners promocionais para exibir na barra lateral do blog e das notícias.</p>
                                    <a href="advertisement-sidebar-add.php" class="btn btn-primary btn-sm rounded-pill px-3">
                                        <i class="bi bi-plus-lg me-1"></i> Adicionar Primeiro Banner
                                    </a>
                                </td>
                            </tr>
                        <?php else:
                            $seq = 0;
                            foreach ($ads as $row):
                                $seq++;
                                $id     = (int)$row['adv_id'];
                                $photo  = trim((string)($row['adv_photo'] ?? ''));
                                $url    = trim((string)($row['adv_url'] ?? ''));
                                $title  = trim((string)($row['adv_title'] ?? ''));
                                $loc    = ($row['adv_location'] ?? '') === 'Sidebar Top' ? 'Sidebar Top' : 'Sidebar Bottom';
                                $isShow = (($row['adv_status'] ?? 'Show') !== 'Hide');
                                $info   = pronto_adv_img_info($photo);
                        ?>
                            <tr id="tr-adv-sb-<?= $id; ?>"
                                data-loc="<?= $loc === 'Sidebar Top' ? 'top' : 'bottom'; ?>"
                                data-status="<?= $isShow ? 'active' : 'inactive'; ?>">
                                <td class="text-center fw-semibold text-body-secondary small"><?= $seq; ?></td>
                                <td>
                                    <?php if ($info['exists']): ?>
                                        <img src="<?= $info['url']; ?>" alt="Banner #<?= $id; ?>" class="rounded border shadow-2xs" style="width: 120px; max-height: 75px; object-fit: cover;">
                                        <?php if ($info['is_placeholder']): ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle d-block mt-1" style="font-size: 10px;">Imagem modelo antiga</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border">Arquivo ausente</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-body mb-1"><?= htmlspecialchars($title ?: 'Banner Lateral #' . $id, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <?php if ($url !== ''): ?>
                                        <div class="small text-primary text-truncate" style="max-width: 320px;" title="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="bi bi-link-45deg me-1"></i><?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="small text-body-secondary fst-italic">Sem URL configurada (apenas exibição visual)</span>
                                    <?php endif; ?>
                                    <?php if ($info['exists']): ?>
                                        <small class="d-block text-body-secondary mt-1" style="font-size: 11px;"><?= $info['dims']; ?> · <?= $info['size_kb']; ?> KB</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $loc === 'Sidebar Top' ? 'bg-info-subtle text-info border border-info-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle'; ?> rounded-pill px-3">
                                        <?= $loc === 'Sidebar Top' ? 'Topo da Sidebar' : 'Base da Sidebar'; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex align-items-center justify-content-center gap-2 mb-0">
                                        <input class="form-check-input pronto-status-switch m-0"
                                               type="checkbox"
                                               role="switch"
                                               data-entity="advertisement_sidebar"
                                               data-id="<?= $id; ?>"
                                               data-name="<?= htmlspecialchars($title ?: $loc . ' #' . $id, ENT_QUOTES, 'UTF-8'); ?>"
                                               data-status-type="string"
                                               data-active-text="Exibindo"
                                               data-inactive-text="Oculto"
                                               data-badge-target="#badge_sb_<?= $id; ?>"
                                               <?= $isShow ? 'checked' : ''; ?>>
                                        <span id="badge_sb_<?= $id; ?>" class="badge <?= $isShow ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle'; ?> rounded-pill small status-badge">
                                            <?= $isShow ? 'Exibindo' : 'Oculto'; ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="advertisement-sidebar-edit.php?id=<?= $id; ?>" class="btn btn-outline-primary btn-sm" data-bs-toggle="tooltip" title="Editar banner">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm btn-del-sidebar-ad"
                                                data-id="<?= $id; ?>"
                                                data-name="<?= htmlspecialchars($title ?: $loc . ' #' . $id, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-bs-toggle="tooltip"
                                                title="Excluir banner">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    window.updateSummaryCounters = function () {
        const rows = document.querySelectorAll('#tabelaSidebarAds tbody tr[data-status]');
        let show = 0, hide = 0;
        rows.forEach(r => {
            if (r.getAttribute('data-status') === 'active') show++;
            else hide++;
        });
        const eTot = document.getElementById('kpiSidebarTotal');
        const eShw = document.getElementById('kpiSidebarShow');
        const eHid = document.getElementById('kpiSidebarHide');
        if (eTot) eTot.textContent = rows.length;
        if (eShw) eShw.textContent = show;
        if (eHid) eHid.textContent = hide;
    };

    if (window.__psAdvSidebarBound) return;
    window.__psAdvSidebarBound = true;

    document.addEventListener('click', function (e) {
        const table = document.getElementById('tabelaSidebarAds');
        if (!table) return;

        const filterBtn = e.target.closest('.btn-sb-filter');
        if (filterBtn) {
            e.preventDefault();
            document.querySelectorAll('.btn-sb-filter').forEach(b => b.classList.remove('active'));
            filterBtn.classList.add('active');
            const f = filterBtn.getAttribute('data-filter');
            document.querySelectorAll('#tabelaSidebarAds tbody tr[data-status]').forEach(tr => {
                const loc = tr.getAttribute('data-loc');
                const st  = tr.getAttribute('data-status');
                let ok = true;
                if (f === 'top') ok = (loc === 'top');
                else if (f === 'bottom') ok = (loc === 'bottom');
                else if (f === 'show') ok = (st === 'active');
                tr.classList.toggle('d-none', !ok);
            });
            return;
        }

        const btnDel = e.target.closest('.btn-del-sidebar-ad');
        if (btnDel) {
            e.preventDefault();
            const id   = btnDel.getAttribute('data-id');
            const name = btnDel.getAttribute('data-name') || 'este banner';

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'question',
                    title: 'Excluir Banner?',
                    html: `Deseja remover definitivamente <strong>${name}</strong>?`,
                    showCancelButton: true,
                    confirmButtonText: '<i class="bi bi-trash3 me-1"></i> Sim, Excluir',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    reverseButtons: true
                }).then(res => {
                    if (!res.isConfirmed) return;
                    const fd = new FormData();
                    fd.append('action', 'delete_sidebar_ad');
                    fd.append('id', id);

                    fetch('advertisement-sidebar.php', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            const tr = document.getElementById('tr-adv-sb-' + id);
                            if (tr) {
                                tr.remove();
                                if (typeof window.updateSummaryCounters === 'function') window.updateSummaryCounters();
                            }
                            if (typeof toastr !== 'undefined') toastr.success(data.message);
                        } else {
                            Swal.fire({ icon: 'error', title: 'Erro', text: data.message || 'Falha ao excluir.' });
                        }
                    })
                    .catch(() => Swal.fire({ icon: 'error', title: 'Erro de Rede', text: 'Não foi possível comunicar com o servidor.' }));
                });
            }
        }
    });
})();
</script>

<?php require_once('footer.php'); ?>
