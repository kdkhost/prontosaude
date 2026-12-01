<?php
include_once 'header.php';

$whats_raw = !empty($contact_phone) ? $contact_phone : '21985831464';
$whats_clean = preg_replace('/\D/', '', $whats_raw);
if (strlen($whats_clean) <= 11 && substr($whats_clean, 0, 2) !== '55') {
    $whats_clean = '55' . $whats_clean;
}

$is_admin_vagas_preview = function_exists('pronto_is_admin_logged') && pronto_is_admin_logged();
if ($is_admin_vagas_preview) {
    $statement = $pdo->prepare("SELECT * FROM tbl_trabalhe ORDER BY status DESC, id DESC");
} else {
    $statement = $pdo->prepare("SELECT * FROM tbl_trabalhe WHERE status = 1 ORDER BY id DESC");
}
$statement->execute();
$vagas = $statement->fetchAll(PDO::FETCH_ASSOC);
$total_vagas = count($vagas);

$vagas_per_page = 6;
$total_pages    = max(1, (int)ceil($total_vagas / $vagas_per_page));
$current_page   = max(1, min($total_pages, (int)($_GET['pagina'] ?? 1)));
$offset         = ($current_page - 1) * $vagas_per_page;
$vagas_pagina   = array_slice($vagas, $offset, $vagas_per_page);

$vagaPlainText = function ($raw) {
    $spaced = str_ireplace(['<br>', '<br/>', '<br />', '</p>', '</li>', '</h1>', '</h2>', '</h3>', '</div>'], ' ', (string)($raw ?? ''));
    $plain = trim(html_entity_decode(strip_tags($spaced), ENT_QUOTES, 'UTF-8'));
    $plain = preg_replace('/\s+/u', ' ', $plain);
    return ($plain === '0') ? '' : trim($plain);
};

$modais_vagas = [];
?>

<!-- Banner Superior Padronizado -->
<div class="page-banner" style="background-image: url(<?= BASE_URL; ?>assets/uploads/department-1.png);">
    <div class="overlay"></div>
    <div class="container">
        <div class="row">
            <div class="col-md-12 text-center">
                <div class="banner-text">
                    <span class="ps-section-badge mb-2"><i class="fas fa-briefcase"></i> Carreiras &amp; Oportunidades</span>
                    <h1 class="mt-2 mb-2">Trabalhe Conosco</h1>
                    <p>Faça parte de uma equipe comprometida com a excelência médica, o acolhimento humanizado e a saúde integrada.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Seção Principal de Vagas -->
<section class="ps-foco-services section-servicos" style="padding: 50px 0;">
    <div class="container" style="max-width: 1240px;">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 pb-3 border-bottom" style="border-color: rgba(10, 107, 116, 0.12) !important;">
            <div>
                <span class="fw-bold text-uppercase small d-block mb-1" style="color: var(--ps-primary); letter-spacing: 0.05em;">Junte-se à nossa rede</span>
                <h2 class="h3 fw-bold mb-1" style="color: var(--ps-title);">Oportunidades em Aberto</h2>
                <p class="small mb-0 text-muted">Confira as vagas disponíveis na Pronto Saúde e envie sua candidatura para crescer conosco.</p>
            </div>
            <div>
                <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background: rgba(10, 107, 116, 0.1); color: var(--ps-primary); font-size: 0.82rem;">
                    <i class="fas fa-user-tie me-1"></i>
                    <?= $total_vagas === 1 ? '1 oportunidade listada' : $total_vagas . ' oportunidades listadas'; ?>
                </span>
            </div>
        </div>

        <?php if ($total_vagas > 0): ?>
            <div class="row g-4">
                <?php foreach ($vagas_pagina as $row):
                    $vaga_id     = (int)$row['id'];
                    $vaga_aberta = ((int)($row['status'] ?? 0) === 1);
                    if (!$vaga_aberta && $is_admin_vagas_preview && function_exists('pronto_set_admin_preview_notice') && empty($GLOBALS['ps_admin_preview_notice'])) {
                        pronto_set_admin_preview_notice('Exibindo vagas pausadas no Modo Preview do Administrador.');
                    }

                    $foto_file = basename((string)($row['foto'] ?? ''));
                    if ($foto_file !== '' && is_file(__DIR__ . '/assets/uploads/' . $foto_file)) {
                        $foto_vaga = BASE_URL . 'assets/uploads/' . rawurlencode($foto_file) . '?v=' . (@filemtime(__DIR__ . '/assets/uploads/' . $foto_file) ?: time());
                    } elseif (is_file(__DIR__ . '/assets/uploads/vagas/sem-foto.gif')) {
                        $foto_vaga = BASE_URL . 'assets/uploads/vagas/sem-foto.gif';
                    } else {
                        $foto_vaga = BASE_URL . 'assets/uploads/department-1.png';
                    }

                    $titulo_fmt  = trim((string)($row['titulo'] ?? '')) ?: 'Oportunidade Pronto Saúde';
                    $local_fmt   = $vagaPlainText($row['local'] ?? '') ?: 'Rede Pronto Saúde';
                    $carga_fmt   = $vagaPlainText($row['carga'] ?? '') ?: 'A combinar';
                    $horario_fmt = $vagaPlainText($row['horario'] ?? '');
                    $salario_raw = $vagaPlainText($row['salario'] ?? '');
                    $salario_sem_zero = trim((string)preg_replace('/^(r\$\s*)?0+([,.]0+)?$/i', '', $salario_raw));
                    $salario_fmt = ($salario_raw !== '' && $salario_sem_zero !== '') ? $salario_raw : 'A Combinar';
                    $req_plain   = $vagaPlainText($row['requisitos'] ?? '');
                    $benef_plain = $vagaPlainText($row['beneficios'] ?? '');
                    $det_plain   = $vagaPlainText($row['detalhes'] ?? '');

                    $whats_text = urlencode('Olá! Gostaria de me candidatar para a vaga de: *' . $titulo_fmt . '* anunciada no site da Pronto Saúde.');
                    $modal_id   = 'modalVaga-' . $vaga_id;
                ?>
                <div class="col-md-6 col-lg-4">
                    <article class="ps-service-card-modern ps-vaga-card">
                        <div class="ps-service-thumb">
                            <img src="<?= htmlspecialchars($foto_vaga, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($titulo_fmt, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async">
                            <span class="ps-service-price-tag <?= $vaga_aberta ? 'ps-vaga-badge-open' : 'ps-vaga-badge-paused'; ?>">
                                <i class="fas fa-briefcase me-1"></i> <?= $vaga_aberta ? 'Vaga Aberta' : 'Pausada (Só Admin)'; ?>
                            </span>
                        </div>
                        <div class="ps-service-body">
                            <h3 class="ps-service-title mb-2"><?= htmlspecialchars($titulo_fmt, ENT_QUOTES, 'UTF-8'); ?></h3>

                            <span class="ps-vaga-salary-pill">
                                <i class="fas fa-money-bill-wave"></i>
                                <?= htmlspecialchars(mb_strimwidth($salario_fmt, 0, 34, '...'), ENT_QUOTES, 'UTF-8'); ?>
                            </span>

                            <ul class="ps-vaga-meta-list">
                                <li>
                                    <i class="fas fa-map-marker-alt text-danger"></i>
                                    <span><?= htmlspecialchars(mb_strimwidth($local_fmt, 0, 54, '...'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </li>
                                <li>
                                    <i class="fas fa-clock text-primary"></i>
                                    <span><?= htmlspecialchars(mb_strimwidth($carga_fmt, 0, 48, '...'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </li>
                                <?php if ($horario_fmt !== ''): ?>
                                    <li>
                                        <i class="fas fa-calendar-alt text-info"></i>
                                        <span><?= htmlspecialchars(mb_strimwidth($horario_fmt, 0, 44, '...'), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </li>
                                <?php endif; ?>
                            </ul>

                            <?php if ($req_plain !== ''): ?>
                                <p class="ps-vaga-summary"><?= htmlspecialchars(mb_strimwidth($req_plain, 0, 130, '...'), ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>

                            <div class="ps-vaga-actions">
                                <button type="button" class="ps-vaga-btn-details" data-bs-toggle="modal" data-bs-target="#<?= $modal_id; ?>">
                                    <i class="fas fa-info-circle"></i> Detalhes
                                </button>
                                <a href="https://wa.me/<?= $whats_clean; ?>?text=<?= $whats_text; ?>" target="_blank" rel="noopener noreferrer" class="ps-vaga-btn-apply">
                                    <i class="fab fa-whatsapp"></i> Candidatar
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
                <?php
                ob_start();
                ?>
                <div class="modal fade ps-vaga-modal" id="<?= $modal_id; ?>" tabindex="-1" aria-labelledby="modalLabel-<?= $vaga_id; ?>" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h4 class="modal-title fw-bold mb-0 fs-5 text-white d-flex align-items-center gap-2" id="modalLabel-<?= $vaga_id; ?>">
                                    <i class="fas fa-briefcase"></i>
                                    <span><?= htmlspecialchars($titulo_fmt, ENT_QUOTES, 'UTF-8'); ?></span>
                                </h4>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-2 mb-4">
                                    <div class="col-sm-6 col-lg-3">
                                        <div class="ps-vaga-modal-meta h-100">
                                            <span class="d-block small text-muted text-uppercase fw-semibold" style="font-size: 0.7rem;">Localidade</span>
                                            <strong class="small d-block mt-1"><?= htmlspecialchars($local_fmt, ENT_QUOTES, 'UTF-8'); ?></strong>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-lg-3">
                                        <div class="ps-vaga-modal-meta h-100">
                                            <span class="d-block small text-muted text-uppercase fw-semibold" style="font-size: 0.7rem;">Carga Horária</span>
                                            <strong class="small d-block mt-1"><?= htmlspecialchars($carga_fmt, ENT_QUOTES, 'UTF-8'); ?></strong>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-lg-3">
                                        <div class="ps-vaga-modal-meta h-100">
                                            <span class="d-block small text-muted text-uppercase fw-semibold" style="font-size: 0.7rem;">Horário</span>
                                            <strong class="small d-block mt-1"><?= $horario_fmt !== '' ? htmlspecialchars($horario_fmt, ENT_QUOTES, 'UTF-8') : 'A combinar'; ?></strong>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-lg-3">
                                        <div class="ps-vaga-modal-meta h-100">
                                            <span class="d-block small text-muted text-uppercase fw-semibold" style="font-size: 0.7rem;">Remuneração</span>
                                            <strong class="small d-block mt-1 text-success"><?= htmlspecialchars($salario_fmt, ENT_QUOTES, 'UTF-8'); ?></strong>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($req_plain !== ''): ?>
                                    <div class="mb-4">
                                        <h5 class="ps-vaga-modal-section-title"><i class="fas fa-check-square"></i> Requisitos &amp; Atribuições</h5>
                                        <div class="ps-vaga-modal-richtext"><?= nl2br((string)$row['requisitos']); ?></div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($benef_plain !== ''): ?>
                                    <div class="mb-4">
                                        <h5 class="ps-vaga-modal-section-title"><i class="fas fa-gift"></i> Benefícios Oferecidos</h5>
                                        <div class="ps-vaga-modal-richtext"><?= nl2br((string)$row['beneficios']); ?></div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($det_plain !== ''): ?>
                                    <div class="mb-0">
                                        <h5 class="ps-vaga-modal-section-title"><i class="fas fa-info-circle"></i> Observações Complementares</h5>
                                        <div class="ps-vaga-modal-richtext"><?= nl2br((string)$row['detalhes']); ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="modal-footer bg-light border-top py-3 px-4">
                                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Fechar</button>
                                <a href="https://wa.me/<?= $whats_clean; ?>?text=<?= $whats_text; ?>" target="_blank" rel="noopener noreferrer" class="ps-vaga-btn-apply px-4 py-2" style="flex: 0 1 auto;">
                                    <i class="fab fa-whatsapp"></i> Enviar Candidatura via WhatsApp
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                $modais_vagas[] = ob_get_clean();
                endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <nav aria-label="Paginação de oportunidades" class="mt-4 pt-2 d-flex flex-column align-items-center gap-2">
                <ul class="pagination ps-vagas-pagination mb-0">
                    <li class="page-item <?= ($current_page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?= ($current_page > 1) ? '?pagina=' . ($current_page - 1) : '#'; ?>" aria-label="Página anterior">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    <?php for ($pg = 1; $pg <= $total_pages; $pg++): ?>
                        <li class="page-item <?= ($pg === $current_page) ? 'active' : ''; ?>" <?= ($pg === $current_page) ? 'aria-current="page"' : ''; ?>>
                            <a class="page-link" href="?pagina=<?= $pg; ?>"><?= $pg; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?= ($current_page < $total_pages) ? '?pagina=' . ($current_page + 1) : '#'; ?>" aria-label="Próxima página">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                </ul>
                <span class="small text-muted">Página <?= $current_page; ?> de <?= $total_pages; ?> · <?= $total_vagas; ?> oportunidades</span>
            </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="ps-page-content-box text-center py-5 px-4">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 72px; height: 72px; background: rgba(10, 107, 116, 0.1); color: var(--ps-primary);">
                    <i class="fas fa-briefcase fs-2"></i>
                </div>
                <h3 class="h4 fw-bold mb-2">No momento não há vagas abertas para preenchimento imediato</h3>
                <p class="text-muted mx-auto mb-0" style="max-width: 560px;">
                    Mesmo assim, adoraríamos conhecer o seu perfil profissional! Envie seu currículo para o nosso Banco de Talentos logo abaixo e participe das próximas seleções.
                </p>
            </div>
        <?php endif; ?>

        <!-- Banco de Talentos -->
        <div class="ps-talent-banner mt-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="ps-talent-pill mb-3">
                        <i class="fas fa-paper-plane text-success"></i> Banco de Talentos Pronto Saúde
                    </span>
                    <h3 class="h3 fw-bold text-white mb-2">Envie seu Currículo para Nossa Equipe</h3>
                    <p class="mb-3" style="color: rgba(255, 255, 255, 0.88); font-size: 0.98rem; line-height: 1.6;">
                        Estamos em constante expansão e sempre abertos a novos profissionais médicos, odontológicos, assistenciais e administrativos.
                        Encaminhe seu currículo atualizado com o cargo de interesse para:
                        <a href="mailto:supervisao@prontosauderj.com.br" class="fw-bold text-decoration-underline" style="color: #87cca4;">supervisao@prontosauderj.com.br</a>
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="ps-talent-pill"><i class="fas fa-user-md"></i> Médicos &amp; Especialistas</span>
                        <span class="ps-talent-pill"><i class="fas fa-notes-medical"></i> Enfermagem &amp; Exames</span>
                        <span class="ps-talent-pill"><i class="fas fa-headset"></i> Recepção &amp; Administrativo</span>
                    </div>
                </div>
                <div class="col-lg-4 text-lg-end text-center">
                    <a href="mailto:supervisao@prontosauderj.com.br?subject=Envio%20de%20Curr%C3%ADculo%20-%20Banco%20de%20Talentos%20Pronto%20Sa%C3%BAde" class="ps-talent-email-btn">
                        <i class="fas fa-envelope"></i> Enviar Currículo por E-mail
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
if (!empty($modais_vagas)) {
    echo implode("\n", $modais_vagas);
}
include_once 'footer.php';
?>
