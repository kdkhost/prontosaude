<?php
require_once('header.php');
require_once(__DIR__ . '/inc/advertisement_admin_helper.php');

pronto_adv_ensure_columns($pdo, 'tbl_advertisement_sidebar');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_sidebar_ad') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $id           = (int)($_POST['adv_id'] ?? 0);
    $adv_location = (($_POST['adv_location'] ?? '') === 'Sidebar Bottom') ? 'Sidebar Bottom' : 'Sidebar Top';
    $adv_url      = trim((string)($_POST['adv_url'] ?? ''));
    $adv_title    = trim(strip_tags((string)($_POST['adv_title'] ?? '')));
    $adv_status   = (($_POST['adv_status'] ?? 'Show') === 'Hide') ? 'Hide' : 'Show';

    $st = $pdo->prepare("SELECT * FROM tbl_advertisement_sidebar WHERE adv_id = ? LIMIT 1");
    $st->execute([$id]);
    $cur = $st->fetch(PDO::FETCH_ASSOC);

    if (!$cur) {
        echo json_encode(['status' => 'error', 'message' => 'Banner não encontrado.']);
        exit;
    }

    $oldPhoto = (string)($cur['adv_photo'] ?? '');
    $upload = ['ok' => true, 'filename' => $oldPhoto, 'error' => ''];
    if (!empty($_FILES['photo']['name'])) {
        $upload = pronto_adv_process_upload($_FILES['photo'], 'adv-sidebar-' . $id, $oldPhoto);
        if (!$upload['ok']) {
            echo json_encode(['status' => 'error', 'message' => $upload['error']]);
            exit;
        }
    }

    try {
        $upd = $pdo->prepare("UPDATE tbl_advertisement_sidebar SET adv_photo = ?, adv_url = ?, adv_location = ?, adv_title = ?, adv_status = ? WHERE adv_id = ?");
        $upd->execute([$upload['filename'], $adv_url, $adv_location, $adv_title, $adv_status, $id]);

        $info = pronto_adv_img_info($upload['filename']);
        echo json_encode([
            'status'   => 'success',
            'message'  => 'Banner lateral atualizado com sucesso!',
            'img_url'  => $info['url'],
            'img_dims' => $info['dims'],
            'img_size' => $info['size_kb']
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao atualizar: ' . $e->getMessage()]);
    }
    exit;
}

$id = (int)($_REQUEST['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM tbl_advertisement_sidebar WHERE adv_id = ? LIMIT 1");
$st->execute([$id]);
$row = $st->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo '<div class="app-content"><div class="container-fluid py-5 text-center"><h4>Banner não encontrado.</h4><a href="advertisement-sidebar.php" class="btn btn-primary mt-2">Voltar</a></div></div>';
    require_once('footer.php');
    exit;
}

$adv_photo    = (string)($row['adv_photo'] ?? '');
$adv_url      = (string)($row['adv_url'] ?? '');
$adv_location = (string)($row['adv_location'] ?? 'Sidebar Top');
$adv_title    = (string)($row['adv_title'] ?? '');
$adv_status   = (($row['adv_status'] ?? 'Show') === 'Hide') ? 'Hide' : 'Show';
$info         = pronto_adv_img_info($adv_photo);
?>

<div class="app-content-header pb-2 mb-3 border-bottom">
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="mb-1 fw-bold text-body"><i class="bi bi-pencil-square text-primary me-2"></i>Editar Banner Lateral #<?= $id; ?></h3>
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><i class="bi bi-house-door"></i> Início</a></li>
                    <li class="breadcrumb-item"><a href="advertisement-sidebar.php" class="text-decoration-none">Banners Laterais</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Editar</li>
                </ol>
            </div>
            <div>
                <a href="advertisement-sidebar.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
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
                <form id="formEditSidebarAd" data-ajax="true" data-no-spa="true" class="no-spa" enctype="multipart/form-data">
                    <input type="hidden" name="adv_id" value="<?= $id; ?>">

                    <div class="row g-4 mb-3 align-items-center">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold small d-block">Imagem Atual</label>
                            <div class="p-3 border rounded-3 bg-body-tertiary text-center" id="previewEditSidebarBox">
                                <?php if ($info['exists']): ?>
                                    <img src="<?= $info['url']; ?>" class="img-fluid rounded" style="max-height: 160px;">
                                    <div class="small text-body-secondary mt-2"><?= $info['dims']; ?> · <?= $info['size_kb']; ?> KB</div>
                                <?php else: ?>
                                    <span class="text-muted small">Sem imagem</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-bold small">Substituir Imagem (opcional)</label>
                            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" data-dimension="500 x 500 px">
                            <div class="d-flex flex-wrap gap-2 mt-1">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Tamanho Recomendado: 500 x 500 px</span>
                                <span class="badge bg-body-tertiary text-body-secondary border">JPG, PNG, GIF ou WEBP</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold small">Título / Texto Alternativo</label>
                            <input type="text" class="form-control" name="adv_title" value="<?= htmlspecialchars($adv_title, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold small">Posição na Sidebar</label>
                            <select name="adv_location" class="form-select">
                                <option value="Sidebar Top" <?= ($adv_location === 'Sidebar Top') ? 'selected' : ''; ?>>Sidebar Top (Topo da Sidebar)</option>
                                <option value="Sidebar Bottom" <?= ($adv_location === 'Sidebar Bottom') ? 'selected' : ''; ?>>Sidebar Bottom (Base da Sidebar)</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold small">Exibição no Portal</label>
                            <select name="adv_status" class="form-select">
                                <option value="Show" <?= ($adv_status === 'Show') ? 'selected' : ''; ?>>Ativo (Exibir no Site)</option>
                                <option value="Hide" <?= ($adv_status === 'Hide') ? 'selected' : ''; ?>>Oculto (Pausado)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold small">URL de Destino ao Clicar</label>
                        <input type="text" class="form-control" name="adv_url" value="<?= htmlspecialchars($adv_url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex: https://wa.me/... ou page/contato">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" id="btnSalvarSidebarEdit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                            <i class="bi bi-check-lg me-1"></i> Salvar Alterações
                        </button>
                        <a href="advertisement-sidebar.php" class="btn btn-outline-secondary rounded-pill px-4">Voltar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__psAdvSidebarEditBound) return;
    window.__psAdvSidebarEditBound = true;

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('#formEditSidebarAd');
        if (!form) return;
        e.preventDefault();
        e.stopPropagation();

        const btn = document.getElementById('btnSalvarSidebarEdit');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Atualizando...';

        const fd = new FormData(form);
        fd.append('action', 'edit_sidebar_ad');

        fetch('advertisement-sidebar-edit.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = orig;
            if (data.status === 'success') {
                if (data.img_url) {
                    const box = document.getElementById('previewEditSidebarBox');
                    if (box) {
                        box.innerHTML = `<img src="${data.img_url}" class="img-fluid rounded" style="max-height: 160px;"><div class="small text-body-secondary mt-2">${data.img_dims} · ${data.img_size} KB</div>`;
                    }
                }
                if (typeof toastr !== 'undefined') toastr.success(data.message, 'Atualizado!');
                else Swal.fire({ icon: 'success', title: 'Atualizado!', text: data.message, timer: 1400, showConfirmButton: false });
            } else {
                Swal.fire({ icon: 'error', title: 'Atenção', text: data.message || 'Erro ao atualizar.', confirmButtonColor: '#0a6b74' });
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
