<?php
require_once('header.php');
require_once(__DIR__ . '/inc/advertisement_admin_helper.php');

pronto_adv_ensure_columns($pdo, 'tbl_advertisement_home');

// ==============================================================================
// ENDPOINT AJAX: Atualização dos Banners da Página Inicial (adv_id = 1 ou 2)
// ==============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_home_ad') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $adv_id     = (int)($_POST['adv_id'] ?? 0);
    $adv_url    = trim((string)($_POST['adv_url'] ?? ''));
    $adv_title  = trim(strip_tags((string)($_POST['adv_title'] ?? '')));
    $adv_status = (($_POST['adv_status'] ?? 'Show') === 'Hide') ? 'Hide' : 'Show';

    if (!in_array($adv_id, [1, 2], true)) {
        echo json_encode(['status' => 'error', 'message' => 'Slot de publicidade inválido.']);
        exit;
    }

    $stmt_cur = $pdo->prepare("SELECT * FROM tbl_advertisement_home WHERE adv_id = ? LIMIT 1");
    $stmt_cur->execute([$adv_id]);
    $cur_row = $stmt_cur->fetch(PDO::FETCH_ASSOC);
    $old_photo = $cur_row['adv_photo'] ?? '';

    $upload = ['ok' => true, 'filename' => $old_photo, 'error' => ''];
    if (!empty($_FILES['photo']['name'])) {
        $upload = pronto_adv_process_upload($_FILES['photo'], 'adv-' . $adv_id, $old_photo);
        if (!$upload['ok']) {
            echo json_encode(['status' => 'error', 'message' => $upload['error']]);
            exit;
        }
    }

    try {
        if ($cur_row) {
            $upd = $pdo->prepare("UPDATE tbl_advertisement_home SET adv_photo = ?, adv_url = ?, adv_title = ?, adv_status = ? WHERE adv_id = ?");
            $upd->execute([$upload['filename'], $adv_url, $adv_title, $adv_status, $adv_id]);
        } else {
            $loc = ($adv_id === 1) ? 'Header' : 'Under Featured News';
            $ins = $pdo->prepare("INSERT INTO tbl_advertisement_home (adv_id, adv_location, adv_photo, adv_url, adv_title, adv_status) VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([$adv_id, $loc, $upload['filename'], $adv_url, $adv_title, $adv_status]);
        }

        $info = pronto_adv_img_info($upload['filename']);
        echo json_encode([
            'status'     => 'success',
            'message'    => ($adv_id === 1 ? 'Banner Topo da Home' : 'Banner Abaixo das Notícias') . ' atualizado com sucesso!',
            'adv_id'     => $adv_id,
            'adv_photo'  => $upload['filename'],
            'img_url'    => $info['url'],
            'img_dims'   => $info['dims'],
            'img_size'   => $info['size_kb'],
            'adv_status' => $adv_status
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao atualizar no banco: ' . $e->getMessage()]);
    }
    exit;
}

// Carrega os dois espaços da Home
$adsById = [];
try {
    foreach ($pdo->query("SELECT * FROM tbl_advertisement_home ORDER BY adv_id ASC")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $adsById[(int)$r['adv_id']] = $r;
    }
} catch (Exception $e) {}

$slots = [
    1 => [
        'title'       => 'Banner Topo / Destaque da Home',
        'subtitle'    => 'Exibido em faixa de destaque logo após a Hero da página inicial.',
        'badge'       => 'Slot 1 • Topo da Home',
        'dim'         => '349 x 144 px',
        'icon'        => 'bi-layout-text-window-reverse',
        'default_alt' => 'Abertura de Prontuário Online'
    ],
    2 => [
        'title'       => 'Banner Abaixo das Notícias em Destaque',
        'subtitle'    => 'Exibido logo abaixo do carrossel de notícias/artigos na página inicial.',
        'badge'       => 'Slot 2 • Abaixo das Notícias',
        'dim'         => '960 x 250 px',
        'icon'        => 'bi-newspaper',
        'default_alt' => 'Fale Conosco Pronto Saúde'
    ]
];
?>

<style>
.adv-preview-box {
    background: repeating-conic-gradient(rgba(128,128,128,0.06) 0% 25%, transparent 0% 50%) 50% / 16px 16px;
    border: 1px dashed var(--bs-border-color);
    border-radius: 0.85rem;
    min-height: 145px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    position: relative;
    overflow: hidden;
}
.adv-preview-box img {
    max-height: 150px;
    width: auto;
    max-width: 100%;
    border-radius: 0.65rem;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
    object-fit: contain;
}
</style>

<div class="app-content-header pb-2 mb-3 border-bottom">
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="mb-1 fw-bold text-body">
                    <i class="bi bi-megaphone-fill text-primary me-2"></i>Publicidades da Página Inicial
                </h3>
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><i class="bi bi-house-door"></i> Início</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Publicidades Home</li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="../index.php" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm rounded-pill px-3 shadow-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver no Site Público
                </a>
                <a href="advertisement-sidebar.php" class="btn btn-outline-primary btn-sm rounded-pill px-3 shadow-sm">
                    <i class="bi bi-layout-sidebar-inset me-1"></i> Banners Laterais
                </a>
                <a href="advertisement-category.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-sm">
                    <i class="bi bi-tags me-1"></i> Banners de Categorias
                </a>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row g-4">
            <?php foreach ($slots as $slotId => $meta):
                $adRow   = $adsById[$slotId] ?? ['adv_photo' => '', 'adv_url' => '', 'adv_title' => $meta['default_alt'], 'adv_status' => 'Hide'];
                $photo   = trim((string)($adRow['adv_photo'] ?? ''));
                $url     = trim((string)($adRow['adv_url'] ?? ''));
                $title   = trim((string)($adRow['adv_title'] ?? ''));
                $status  = (($adRow['adv_status'] ?? 'Show') === 'Hide') ? 'Hide' : 'Show';
                $isShow  = ($status === 'Show');
                $imgInfo = pronto_adv_img_info($photo);
            ?>
            <div class="col-12 col-xl-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                    <div class="card-header bg-body-tertiary py-3 px-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <i class="bi <?= $meta['icon']; ?> fs-5"></i>
                            </span>
                            <div>
                                <h5 class="fw-bold mb-0 text-body fs-6"><?= $meta['title']; ?></h5>
                                <small class="text-body-secondary"><?= $meta['badge']; ?></small>
                            </div>
                        </div>

                        <div class="form-check form-switch d-inline-flex align-items-center gap-2 mb-0">
                            <input class="form-check-input pronto-status-switch adv-home-switch m-0"
                                   type="checkbox"
                                   role="switch"
                                   data-entity="advertisement_home"
                                   data-id="<?= $slotId; ?>"
                                   data-name="<?= htmlspecialchars($meta['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                   data-status-type="string"
                                   data-active-text="Exibindo no Site"
                                   data-inactive-text="Oculto"
                                   data-badge-target="#badge_home_adv_<?= $slotId; ?>"
                                   data-select-sync="#adv_status_select_<?= $slotId; ?>"
                                   <?= $isShow ? 'checked' : ''; ?>>
                            <span id="badge_home_adv_<?= $slotId; ?>" class="badge <?= $isShow ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle'; ?> rounded-pill small status-badge">
                                <?= $isShow ? 'Exibindo no Site' : 'Oculto'; ?>
                            </span>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <p class="small text-body-secondary mb-3"><?= $meta['subtitle']; ?></p>

                        <!-- Preview atual -->
                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="small fw-semibold text-body-secondary">Prévia Atual</span>
                                <span id="advDimsBadge<?= $slotId; ?>" class="badge bg-body-secondary text-body border small <?= $imgInfo['exists'] ? '' : 'd-none'; ?>">
                                    <?= $imgInfo['exists'] ? ($imgInfo['dims'] . ' · ' . $imgInfo['size_kb'] . ' KB') : ''; ?>
                                </span>
                            </div>
                            <div class="adv-preview-box" id="advPreviewBox<?= $slotId; ?>">
                                <?php if ($imgInfo['exists']): ?>
                                    <img src="<?= $imgInfo['url']; ?>" alt="<?= htmlspecialchars($title ?: $meta['default_alt'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php else: ?>
                                    <div class="text-center text-body-secondary small">
                                        <i class="bi bi-image fs-2 d-block mb-1 opacity-50"></i>
                                        Nenhum banner enviado neste espaço
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form class="form-adv-home no-spa" data-slot="<?= $slotId; ?>" data-ajax="true" data-no-spa="true" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-body">Substituir Imagem do Banner</label>
                                <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" data-dimension="<?= $meta['dim']; ?>">
                                <div class="d-flex flex-wrap gap-2 mt-1">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Recomendado: <?= $meta['dim']; ?></span>
                                    <span class="badge bg-body-tertiary text-body-secondary border">JPG, PNG, GIF ou WEBP</span>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-7">
                                    <label class="form-label small fw-bold text-body">Título / Descrição Acessível (Alt)</label>
                                    <input type="text" class="form-control" name="adv_title" value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex: <?= htmlspecialchars($meta['default_alt'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="form-label small fw-bold text-body">Exibição no Portal</label>
                                    <select class="form-select" name="adv_status" id="adv_status_select_<?= $slotId; ?>">
                                        <option value="Show" <?= $isShow ? 'selected' : ''; ?>>Ativo (Exibir no Site)</option>
                                        <option value="Hide" <?= !$isShow ? 'selected' : ''; ?>>Oculto (Pausado)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-bold text-body">URL de Destino ao Clicar</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-body-tertiary border"><i class="bi bi-link-45deg"></i></span>
                                    <input type="text" class="form-control" name="adv_url" value="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex: https://wa.me/... ou page/contato">
                                </div>
                                <div class="form-text small text-body-secondary">Aceita links completos (`https://...`) ou rotas internas (`page/contato`, `servicos.php?tipo=exames`).</div>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm btn-save-home-ad">
                                    <i class="bi bi-check-lg me-1"></i> Salvar Banner
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__psAdvHomeBound) return;
    window.__psAdvHomeBound = true;

    // Sincroniza switch rápido com o select de status do formulário
    document.addEventListener('change', function (e) {
        const sw = e.target.closest('.adv-home-switch');
        if (!sw) return;
        const selSelector = sw.getAttribute('data-select-sync');
        if (selSelector) {
            const sel = document.querySelector(selSelector);
            if (sel) sel.value = sw.checked ? 'Show' : 'Hide';
        }
    });

    // Submissão AJAX dos formulários da Home
    document.addEventListener('submit', function (e) {
        const form = e.target.closest('.form-adv-home');
        if (!form) return;

        e.preventDefault();
        e.stopPropagation();

        const slotId = form.getAttribute('data-slot');
        const btn = form.querySelector('.btn-save-home-ad');
        const btnOrig = btn ? btn.innerHTML : '';

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Salvando...';
        }

        const formData = new FormData(form);
        formData.append('action', 'save_home_ad');
        formData.append('adv_id', slotId);

        fetch('advertisement-home.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = btnOrig;
            }

            if (data.status === 'success') {
                if (data.img_url) {
                    const box = document.getElementById('advPreviewBox' + slotId);
                    if (box) {
                        box.innerHTML = `<img src="${data.img_url}" alt="Banner atualizado">`;
                    }
                    const dimsBadge = document.getElementById('advDimsBadge' + slotId);
                    if (dimsBadge && data.img_dims) {
                        dimsBadge.textContent = `${data.img_dims} · ${data.img_size} KB`;
                        dimsBadge.classList.remove('d-none');
                    }
                }

                // Atualiza switch e badge de status
                const isShow = (data.adv_status === 'Show');
                const badge = document.getElementById('badge_home_adv_' + slotId);
                const sw = document.querySelector(`.adv-home-switch[data-id="${slotId}"]`);
                if (sw) sw.checked = isShow;
                if (badge) {
                    badge.textContent = isShow ? 'Exibindo no Site' : 'Oculto';
                    badge.className = isShow
                        ? 'badge bg-success-subtle text-success border border-success-subtle rounded-pill small status-badge'
                        : 'badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill small status-badge';
                }

                const fileInput = form.querySelector('input[type="file"]');
                if (fileInput) fileInput.value = '';

                if (typeof toastr !== 'undefined') {
                    toastr.success(data.message, 'Salvo com Sucesso');
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'success', title: 'Salvo!', text: data.message, timer: 1600, showConfirmButton: false });
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Atenção', text: data.message || 'Erro ao salvar banner.', confirmButtonColor: '#0a6b74' });
                }
            }
        })
        .catch(err => {
            console.error(err);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = btnOrig;
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Falha de Comunicação', text: 'Não foi possível enviar os dados.', confirmButtonColor: '#0a6b74' });
            }
        });
    });
})();
</script>

<?php require_once('footer.php'); ?>
