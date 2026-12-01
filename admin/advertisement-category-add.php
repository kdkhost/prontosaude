<?php
require_once('header.php');
require_once(__DIR__ . '/inc/advertisement_admin_helper.php');

pronto_adv_ensure_columns($pdo, 'tbl_advertisement_category');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_category_ad') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $adv_url    = trim((string)($_POST['adv_url'] ?? ''));
    $adv_title  = trim(strip_tags((string)($_POST['adv_title'] ?? '')));
    $adv_status = (($_POST['adv_status'] ?? 'Show') === 'Hide') ? 'Hide' : 'Show';

    if (empty($_FILES['photo']['name'])) {
        echo json_encode(['status' => 'error', 'message' => 'Selecione uma imagem para o banner.']);
        exit;
    }

    $upload = pronto_adv_process_upload($_FILES['photo'], 'adv-category');
    if (!$upload['ok']) {
        echo json_encode(['status' => 'error', 'message' => $upload['error']]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO tbl_advertisement_category (adv_photo, adv_url, adv_title, adv_status) VALUES (?, ?, ?, ?)");
        $stmt->execute([$upload['filename'], $adv_url, $adv_title, $adv_status]);
        echo json_encode(['status' => 'success', 'message' => 'Banner de categoria cadastrado com sucesso!']);
    } catch (Exception $e) {
        pronto_adv_delete_file($upload['filename']);
        echo json_encode(['status' => 'error', 'message' => 'Erro ao salvar no banco: ' . $e->getMessage()]);
    }
    exit;
}
?>

<div class="app-content-header pb-2 mb-3 border-bottom">
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="mb-1 fw-bold text-body"><i class="bi bi-plus-circle text-primary me-2"></i>Novo Banner Publicitário (Categorias)</h3>
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><i class="bi bi-house-door"></i> Início</a></li>
                    <li class="breadcrumb-item"><a href="advertisement-category.php" class="text-decoration-none">Banners de Categorias</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Adicionar</li>
                </ol>
            </div>
            <div>
                <a href="advertisement-category.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i> Voltar à Listagem
                </a>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <form id="formAddCategoryAd" data-ajax="true" data-no-spa="true" class="no-spa" enctype="multipart/form-data">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-lg-8">
                            <label class="form-label fw-bold small">Imagem do Banner <span class="text-danger">*</span></label>
                            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" data-dimension="750 x 120 px" required>
                            <div class="d-flex flex-wrap gap-2 mt-1">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Tamanho Recomendado: 750 × 120 px (ou 960 × 180 px)</span>
                                <span class="badge bg-body-tertiary text-body-secondary border">JPG, PNG, GIF ou WEBP</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold small">Título / Texto Alternativo</label>
                            <input type="text" class="form-control" name="adv_title" placeholder="Ex: Exames Laboratoriais com Resultado Online">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold small">Exibição no Portal</label>
                            <select name="adv_status" class="form-select">
                                <option value="Show" selected>Ativo (Exibir no Site)</option>
                                <option value="Hide">Oculto (Pausado)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-8">
                            <label class="form-label fw-bold small">URL de Destino ao Clicar</label>
                            <input type="text" class="form-control" name="adv_url" placeholder="Ex: https://wa.me/... ou servicos.php?tipo=exames">
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" id="btnSalvarCategoryAdd" class="btn btn-primary rounded-pill px-4 fw-semibold">
                            <i class="bi bi-check-lg me-1"></i> Salvar Banner
                        </button>
                        <a href="advertisement-category.php" class="btn btn-outline-secondary rounded-pill px-4">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__psAdvCategoryAddBound) return;
    window.__psAdvCategoryAddBound = true;

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('#formAddCategoryAd');
        if (!form) return;
        e.preventDefault();
        e.stopPropagation();

        const btn = document.getElementById('btnSalvarCategoryAdd');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Salvando...';

        const fd = new FormData(form);
        fd.append('action', 'add_category_ad');

        fetch('advertisement-category-add.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = orig;
            if (data.status === 'success') {
                Swal.fire({ icon: 'success', title: 'Cadastrado!', text: data.message, timer: 1400, showConfirmButton: false })
                    .then(() => {
                        if (typeof window.loadPageSPA === 'function') window.loadPageSPA('advertisement-category.php', true);
                        else window.location.href = 'advertisement-category.php';
                    });
            } else {
                Swal.fire({ icon: 'error', title: 'Atenção', text: data.message || 'Erro ao salvar banner.', confirmButtonColor: '#0a6b74' });
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = orig;
            Swal.fire({ icon: 'error', title: 'Erro de Rede', text: 'Não foi possível comunicar com o servidor.' });
        });
    });
})();
</script>

<?php require_once('footer.php'); ?>
