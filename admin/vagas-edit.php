<?php
require_once('header.php');
require_once(__DIR__ . '/inc/vagas_helper.php');

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
           || (isset($_POST['action']) && $_POST['action'] === 'edit_vaga_ajax');

$id = (int)($_REQUEST['id'] ?? 0);
if ($id <= 0) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'Identificador de vaga inválido.']);
        exit;
    }
    header('Location: trabalhe-conosco.php');
    exit;
}

$statement = $pdo->prepare("SELECT * FROM tbl_trabalhe WHERE id = ? LIMIT 1");
$statement->execute([$id]);
$current_vaga = $statement->fetch(PDO::FETCH_ASSOC);

if (!$current_vaga) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'Vaga não encontrada no banco de dados.']);
        exit;
    }
    header('Location: trabalhe-conosco.php');
    exit;
}

$unidades_oficiais = pronto_vaga_unidades_oficiais($pdo);
$cargas_padrao     = pronto_vaga_cargas_padrao();

// Processamento de Atualização (AJAX ou POST tradicional)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['form1']) || $is_ajax)) {
    $validacao = pronto_vaga_validar_campos($_POST, $pdo);
    $valid     = $validacao['ok'] ? 1 : 0;
    $erros     = $validacao['errors'];
    $vdata     = $validacao['data'];

    $current_photo = basename((string)($current_vaga['foto'] ?? ''));
    $final_foto    = $current_photo;

    if (isset($_FILES['photo']) && !empty($_FILES['photo']['name'])) {
        $file_err  = (int)($_FILES['photo']['error'] ?? UPLOAD_ERR_OK);
        $file_name = (string)$_FILES['photo']['name'];
        $file_tmp  = (string)$_FILES['photo']['tmp_name'];
        $file_size = (int)($_FILES['photo']['size'] ?? 0);

        if ($file_err !== UPLOAD_ERR_OK) {
            $valid = 0;
            $erros[] = 'Erro ao enviar o arquivo da foto (Código: ' . $file_err . ').';
        } else {
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (!in_array($ext, $allowed, true)) {
                $valid = 0;
                $erros[] = 'Formato de imagem inválido. Envie JPG, JPEG, PNG, WEBP ou GIF.';
            } elseif ($file_size > 15 * 1024 * 1024) {
                $valid = 0;
                $erros[] = 'A imagem excede o limite máximo permitido de 15MB.';
            } else {
                $dir_uploads = __DIR__ . '/../assets/uploads/';
                if (!is_dir($dir_uploads)) {
                    @mkdir($dir_uploads, 0775, true);
                }
                $new_name = 'vagas-' . $id . '-' . time() . '.' . $ext;
                if (move_uploaded_file($file_tmp, $dir_uploads . $new_name)) {
                    if ($current_photo !== '' && strpos($current_photo, 'sem-foto') === false && is_file($dir_uploads . $current_photo)) {
                        @unlink($dir_uploads . $current_photo);
                    }
                    $final_foto = $new_name;
                } else {
                    $valid = 0;
                    $erros[] = 'Não foi possível gravar a nova imagem no servidor.';
                }
            }
        }
    }

    if ($valid === 1) {
        try {
            $stmt_upd = $pdo->prepare("UPDATE tbl_trabalhe SET
                titulo = ?,
                detalhes = ?,
                foto = ?,
                requisitos = ?,
                carga = ?,
                local = ?,
                beneficios = ?,
                salario = ?,
                horario = ?,
                status = ?,
                modificado = NOW()
                WHERE id = ?");

            $stmt_upd->execute([
                $vdata['titulo'],
                $vdata['detalhes'],
                $final_foto,
                $vdata['requisitos'],
                $vdata['carga'],
                $vdata['local'],
                $vdata['beneficios'],
                $vdata['salario'],
                $vdata['horario'],
                $vdata['status'],
                $id
            ]);

            $current_vaga['titulo']     = $vdata['titulo'];
            $current_vaga['detalhes']   = $vdata['detalhes'];
            $current_vaga['foto']       = $final_foto;
            $current_vaga['requisitos'] = $vdata['requisitos'];
            $current_vaga['carga']      = $vdata['carga'];
            $current_vaga['local']      = $vdata['local'];
            $current_vaga['beneficios'] = $vdata['beneficios'];
            $current_vaga['salario']    = $vdata['salario'];
            $current_vaga['horario']    = $vdata['horario'];
            $current_vaga['status']     = $vdata['status'];

            $success_message = 'Vaga atualizada com sucesso!';

            if ($is_ajax) {
                while (ob_get_level() > 0) { ob_end_clean(); }
                header('Content-Type: application/json; charset=utf-8');
                $foto_exists = ($final_foto !== '' && is_file(__DIR__ . '/../assets/uploads/' . $final_foto));
                echo json_encode([
                    'status'   => 'success',
                    'message'  => $success_message,
                    'foto_url' => $foto_exists
                        ? BASE_URL . 'assets/uploads/' . rawurlencode($final_foto) . '?v=' . time()
                        : BASE_URL . 'assets/uploads/vagas/sem-foto.gif',
                    'foto_name' => $final_foto,
                    'vaga_status' => $vdata['status']
                ]);
                exit;
            }
        } catch (Exception $e) {
            $error_message = 'Erro ao salvar vaga no banco: ' . $e->getMessage();
            if ($is_ajax) {
                while (ob_get_level() > 0) { ob_end_clean(); }
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'error', 'message' => $error_message]);
                exit;
            }
        }
    } else {
        $error_message = implode('<br>', $erros);
        if ($is_ajax) {
            while (ob_get_level() > 0) { ob_end_clean(); }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => $error_message]);
            exit;
        }
    }
}

$titulo     = pronto_vaga_limpar_texto($current_vaga['titulo'] ?? '');
$local      = pronto_vaga_limpar_texto($current_vaga['local'] ?? '');
$carga      = pronto_vaga_limpar_texto($current_vaga['carga'] ?? '');
$horario    = pronto_vaga_limpar_texto($current_vaga['horario'] ?? '');
$salario    = pronto_vaga_limpar_texto($current_vaga['salario'] ?? '');
$requisitos = (string)($current_vaga['requisitos'] ?? '');
$beneficios = ((string)($current_vaga['beneficios'] ?? '') === '0') ? '' : (string)($current_vaga['beneficios'] ?? '');
$detalhes   = (string)($current_vaga['detalhes'] ?? '');
$status     = (int)($current_vaga['status'] ?? 0);
$foto       = basename((string)($current_vaga['foto'] ?? ''));

$local_em_lista = in_array($local, $unidades_oficiais, true);
$carga_em_lista = in_array($carga, $cargas_padrao, true);
$sal_sem_zero   = trim((string)preg_replace('/^(r\$\s*)?0+([,.]0+)?$/i', '', $salario));
$salario_is_combinar = ($salario === '' || $sal_sem_zero === '' || stripos($salario, 'combinar') !== false);

$foto_path_rel = __DIR__ . '/../assets/uploads/' . $foto;
$has_real_foto = ($foto !== '' && is_file($foto_path_rel));
$foto_url      = $has_real_foto
    ? BASE_URL . 'assets/uploads/' . rawurlencode($foto) . '?v=' . (@filemtime($foto_path_rel) ?: time())
    : BASE_URL . 'assets/uploads/vagas/sem-foto.gif';

$foto_dims_txt = '';
if ($has_real_foto) {
    $img_sz = @getimagesize($foto_path_rel);
    $kb = round(@filesize($foto_path_rel) / 1024, 1);
    if ($img_sz) {
        $foto_dims_txt = $img_sz[0] . ' × ' . $img_sz[1] . ' px · ' . $kb . ' KB';
    } else {
        $foto_dims_txt = $kb . ' KB';
    }
}
?>

<!-- Cabeçalho da Página -->
<div class="app-content-header pb-2 mb-3 border-bottom">
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h3 class="mb-0 fw-bold text-body">
                        <i class="bi bi-pencil-square text-primary me-2"></i>Editar Vaga #<?= $id; ?>
                    </h3>
                    <span id="badgeVagaStatusTopo" class="badge <?= ($status === 1) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle'; ?> rounded-pill px-3 py-1">
                        <i class="bi <?= ($status === 1) ? 'bi-check-circle-fill' : 'bi-pause-circle-fill'; ?> me-1"></i>
                        <?= ($status === 1) ? 'Vaga Aberta' : 'Encerrada / Pausada'; ?>
                    </span>
                </div>
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><i class="bi bi-house-door"></i> Início</a></li>
                    <li class="breadcrumb-item"><a href="trabalhe-conosco.php" class="text-decoration-none">Trabalhe Conosco</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($titulo ?: 'Vaga #' . $id, ENT_QUOTES, 'UTF-8'); ?></li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= BASE_URL; ?>trabalhe-conosco.php" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm rounded-pill px-3 shadow-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver no Site
                </a>
                <a href="trabalhe-conosco.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i> Voltar à Listagem
                </a>
                <button type="button" id="btnSalvarVagaTopo" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" onclick="document.getElementById('btnSalvarVaga').click();">
                    <i class="bi bi-floppy-fill me-1"></i> Salvar Alterações
                </button>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-xs mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-xs mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endif; ?>

        <form id="formEditVaga" action="" method="post" enctype="multipart/form-data" data-ajax="true" data-no-spa="true" class="no-spa">
            <input type="hidden" name="id" value="<?= $id; ?>">
            <input type="hidden" name="form1" value="1">
            <input type="hidden" name="status" id="inputVagaStatusHidden" value="<?= $status; ?>">

            <div class="row g-4">
                <!-- Coluna Principal (Campos da Vaga) -->
                <div class="col-12 col-xl-8">
                    <!-- Card 1: Dados Gerais -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-body-tertiary py-3 px-4 border-bottom">
                            <h5 class="card-title fw-bold mb-0 text-body fs-6">
                                <i class="bi bi-briefcase text-primary me-2"></i>Informações Principais da Oportunidade
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label fw-bold small">Cargo / Título da Vaga <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-lg" name="titulo" maxlength="150" value="<?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex.: Recepcionista Hospitalar" required>
                                    <div class="form-text small">Informe exclusivamente o nome do cargo/função (máx. 150 caracteres).</div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold small">Local / Unidade de Trabalho <span class="text-danger">*</span></label>
                                    <select name="local" id="vagaLocalSelect" class="form-select" required>
                                        <option value="">Selecione a unidade...</option>
                                        <?php foreach ($unidades_oficiais as $u): ?>
                                            <option value="<?= htmlspecialchars($u, ENT_QUOTES, 'UTF-8'); ?>" <?= ($local === $u) ? 'selected' : ''; ?>>
                                                <?= htmlspecialchars($u, ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <option value="__outro__" <?= ($local !== '' && !$local_em_lista) ? 'selected' : ''; ?>>Outro local específico...</option>
                                    </select>
                                    <input type="text" class="form-control mt-2 <?= ($local !== '' && !$local_em_lista) ? '' : 'd-none'; ?>"
                                           name="local_custom" id="vagaLocalCustom" maxlength="90"
                                           value="<?= ($local !== '' && !$local_em_lista) ? htmlspecialchars($local, ENT_QUOTES, 'UTF-8') : ''; ?>"
                                           placeholder="Somente nome da unidade ou bairro (máx. 90 chars)">
                                    <div class="form-text small">Exclusivo para a unidade/local (nunca inserir atribuições aqui).</div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <label class="form-label fw-bold small mb-0">Salário / Remuneração</label>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="vagaSalarioCombinarSwitch" name="salario_a_combinar" value="1" <?= $salario_is_combinar ? 'checked' : ''; ?>>
                                            <label class="form-check-label small fw-semibold text-success" for="vagaSalarioCombinarSwitch">A Combinar</label>
                                        </div>
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text bg-body-tertiary text-success"><i class="bi bi-cash-coin"></i></span>
                                        <input type="text" class="form-control no-mask" data-no-mask="true" name="salario" id="vagaSalarioInput" maxlength="60" list="listaSalariosVaga" value="<?= $salario_is_combinar ? 'A Combinar' : htmlspecialchars($salario, ENT_QUOTES, 'UTF-8'); ?>" <?= $salario_is_combinar ? 'readonly' : ''; ?> placeholder="Ex.: R$ 1.800,00 ou deixe vazio para A Combinar">
                                    </div>
                                    <datalist id="listaSalariosVaga">
                                        <option value="A Combinar"></option>
                                        <option value="Piso da Categoria"></option>
                                        <option value="Salário Comercial"></option>
                                        <option value="R$ 1.800,00"></option>
                                        <option value="R$ 2.500,00"></option>
                                    </datalist>
                                    <div class="form-text small">Deixe vazio ou ative &ldquo;A Combinar&rdquo; para não exibir valor fixo.</div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold small">Carga Horária</label>
                                    <select name="carga" id="vagaCargaSelect" class="form-select">
                                        <?php foreach ($cargas_padrao as $c): ?>
                                            <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8'); ?>" <?= ($carga === $c) ? 'selected' : ''; ?>>
                                                <?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <option value="__outra__" <?= ($carga !== '' && !$carga_em_lista) ? 'selected' : ''; ?>>Outra carga horária...</option>
                                    </select>
                                    <input type="text" class="form-control mt-2 <?= ($carga !== '' && !$carga_em_lista) ? '' : 'd-none'; ?>"
                                           name="carga_custom" id="vagaCargaCustom" maxlength="60"
                                           value="<?= ($carga !== '' && !$carga_em_lista) ? htmlspecialchars($carga, ENT_QUOTES, 'UTF-8') : ''; ?>"
                                           placeholder="Ex.: 24 horas semanais ou Escala 5x2">
                                    <div class="form-text small">Exclusivo para jornada ou escala de trabalho.</div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold small">Horário de Trabalho</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-body-tertiary text-info"><i class="bi bi-calendar-week"></i></span>
                                        <input type="text" class="form-control no-mask" data-no-mask="true" name="horario" id="vagaHorarioInput" maxlength="80" list="listaHorariosVaga" value="<?= htmlspecialchars($horario, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex.: 08:00 às 17:00 (Seg a Sex)">
                                    </div>
                                    <datalist id="listaHorariosVaga">
                                        <option value="08:00 às 17:00 (Seg a Sex)"></option>
                                        <option value="07:00 às 13:00 (Manhã)"></option>
                                        <option value="13:00 às 19:00 (Tarde)"></option>
                                        <option value="07:00 às 19:00 (Escala 12x36)"></option>
                                        <option value="A combinar"></option>
                                    </datalist>
                                    <div class="form-text small">Exclusivo para turno ou faixa de horário (máx. 80 caracteres).</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Requisitos, Benefícios e Detalhes -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-body-tertiary py-3 px-4 border-bottom">
                            <h5 class="card-title fw-bold mb-0 text-body fs-6">
                                <i class="bi bi-list-check text-primary me-2"></i>Descrição, Requisitos e Benefícios
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-4">
                                <label class="form-label fw-bold small">Requisitos &amp; Atribuições <span class="text-danger">*</span></label>
                                <textarea class="form-control ps-vaga-editor" name="requisitos" id="vagaRequisitosEditor" rows="7" placeholder="Descreva as responsabilidades, escolaridade e experiência desejada..."><?= htmlspecialchars($requisitos, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold small">Benefícios Oferecidos</label>
                                <textarea class="form-control ps-vaga-editor" name="beneficios" id="vagaBeneficiosEditor" rows="4" placeholder="Ex.: Vale-transporte, vale-alimentação, plano de saúde, desconto no Cartão Fidelidade..."><?= htmlspecialchars($beneficios, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>

                            <div class="mb-0">
                                <label class="form-label fw-bold small">Observações / Detalhes Complementares <span class="text-body-secondary fw-normal">(opcional)</span></label>
                                <textarea class="form-control ps-vaga-editor" name="detalhes" id="vagaDetalhesEditor" rows="4" placeholder="Informações adicionais sobre o processo seletivo ou ambiente de trabalho..."><?= htmlspecialchars($detalhes, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Coluna Lateral (Status e Foto) -->
                <div class="col-12 col-xl-4">
                    <!-- Card Publicação -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-body-tertiary py-3 px-4 border-bottom">
                            <h6 class="card-title fw-bold mb-0 text-body">
                                <i class="bi bi-sliders text-success me-2"></i>Controle de Publicação
                            </h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="p-3 rounded-3 border bg-body-tertiary mb-3">
                                <div class="form-check form-switch d-flex align-items-center gap-2 mb-1">
                                    <input class="form-check-input fs-5 m-0" type="checkbox" role="switch" id="vagaStatusSwitch" <?= ($status === 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-bold ms-1 <?= ($status === 1) ? 'text-success' : 'text-warning'; ?>" for="vagaStatusSwitch" id="vagaStatusLabel">
                                        <?= ($status === 1) ? 'Vaga Aberta (Ativa no Site)' : 'Encerrada / Pausada'; ?>
                                    </label>
                                </div>
                                <small class="text-body-secondary d-block">
                                    Apenas vagas marcadas como abertas aparecem na página pública de Trabalhe Conosco.
                                </small>
                            </div>

                            <?php if (!empty($current_vaga['criado']) || !empty($current_vaga['modificado'])): ?>
                            <div class="small text-body-secondary mb-3 d-flex flex-column gap-1">
                                <?php if (!empty($current_vaga['criado'])): ?>
                                    <div><i class="bi bi-calendar-plus me-1 text-primary"></i> Criada em: <strong><?= function_exists('pronto_format_date') ? pronto_format_date($current_vaga['criado']) : htmlspecialchars($current_vaga['criado']); ?></strong></div>
                                <?php endif; ?>
                                <?php if (!empty($current_vaga['modificado']) && strpos($current_vaga['modificado'], '0000-00-00') === false): ?>
                                    <div><i class="bi bi-clock-history me-1 text-info"></i> Atualizada em: <strong><?= function_exists('pronto_format_date') ? pronto_format_date($current_vaga['modificado']) : htmlspecialchars($current_vaga['modificado']); ?></strong></div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <div class="d-grid gap-2">
                                <button type="submit" id="btnSalvarVaga" class="btn btn-primary rounded-pill py-2 fw-semibold">
                                    <i class="bi bi-floppy2-fill me-1"></i> Salvar Alterações
                                </button>
                                <a href="<?= BASE_URL; ?>trabalhe-conosco.php" target="_blank" rel="noopener" class="btn btn-outline-info rounded-pill py-2 fw-semibold">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver Vagas no Site
                                </a>
                                <a href="trabalhe-conosco.php" class="btn btn-outline-secondary rounded-pill py-2">
                                    <i class="bi bi-arrow-left me-1"></i> Voltar à Listagem
                                </a>
                            </div>

                            <div class="mt-3 text-center text-body-secondary small">
                                <i class="bi bi-keyboard me-1"></i> Dica: Pressione <strong>Ctrl + S</strong> para salvar rapidamente.
                            </div>
                        </div>
                    </div>

                    <!-- Card Foto -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-body-tertiary py-3 px-4 border-bottom">
                            <h6 class="card-title fw-bold mb-0 text-body">
                                <i class="bi bi-image text-primary me-2"></i>Imagem de Destaque
                            </h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="p-2 border rounded-3 bg-body-tertiary text-center mb-3" id="vagaFotoPreviewBox">
                                <div class="ratio ratio-4x3 rounded-2 overflow-hidden bg-body">
                                    <img src="<?= htmlspecialchars($foto_url, ENT_QUOTES, 'UTF-8'); ?>" id="vagaFotoPreviewImg" alt="<?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8'); ?>" class="w-100 h-100 object-fit-cover">
                                </div>
                                <div class="small text-body-secondary mt-2" id="vagaFotoMeta">
                                    <?= $has_real_foto ? htmlspecialchars($foto, ENT_QUOTES, 'UTF-8') . ($foto_dims_txt ? ' · ' . $foto_dims_txt : '') : 'Usando imagem padrão do sistema'; ?>
                                </div>
                            </div>

                            <label class="form-label fw-bold small">Alterar Imagem da Vaga <span class="text-body-secondary fw-normal">(opcional)</span></label>
                            <input type="file" name="photo" id="vagaFotoInput" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" data-dimension="600 x 600 px">
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Recomendado: 600 × 600 px ou 4:3</span>
                                <span class="badge bg-body-tertiary text-body-secondary border">JPG, PNG, GIF ou WEBP (máx. 15MB)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    function initVagasEditView() {
        const form = document.getElementById('formEditVaga');
        if (!form) return;

        if (typeof window.jQuery !== 'undefined' && typeof window.jQuery.fn.summernote !== 'undefined') {
            form.querySelectorAll('.ps-vaga-editor').forEach(function (el) {
                const $ed = window.jQuery(el);
                if ($ed.hasClass('ps-summernote-init') || $ed.data('summernote') || $ed.siblings('.note-editor').length > 0) {
                    return;
                }
                $ed.addClass('ps-summernote-init');
                const rows = parseInt($ed.attr('rows') || '4', 10);
                const h = Math.min(320, Math.max(140, rows * 32));
                $ed.summernote({
                    tabsize: 2,
                    height: h,
                    lang: 'pt-BR',
                    dialogsInBody: true,
                    placeholder: $ed.attr('placeholder') || '',
                    toolbar: [
                        ['style', ['bold', 'italic', 'underline', 'clear']],
                        ['para', ['ul', 'ol', 'paragraph']],
                        ['insert', ['link']],
                        ['view', ['codeview']]
                    ],
                    callbacks: {
                        onChange: function (contents) {
                            $ed.val(contents);
                        }
                    }
                });
            });
        }
    }

    initVagasEditView();

    if (window.__psVagasEditBound) return;
    window.__psVagasEditBound = true;

    document.addEventListener('change', function (e) {
        if (e.target.id === 'vagaLocalSelect') {
            const custom = document.getElementById('vagaLocalCustom');
            if (custom) {
                const isCustom = (e.target.value === '__outro__');
                custom.classList.toggle('d-none', !isCustom);
                if (isCustom) custom.focus();
            }
            return;
        }

        if (e.target.id === 'vagaCargaSelect') {
            const custom = document.getElementById('vagaCargaCustom');
            if (custom) {
                const isCustom = (e.target.value === '__outra__');
                custom.classList.toggle('d-none', !isCustom);
                if (isCustom) custom.focus();
            }
            return;
        }

        if (e.target.id === 'vagaSalarioCombinarSwitch') {
            const salInput = document.getElementById('vagaSalarioInput');
            if (salInput) {
                if (e.target.checked) {
                    salInput.dataset.prevVal = salInput.value;
                    salInput.value = 'A Combinar';
                    salInput.readOnly = true;
                } else {
                    salInput.readOnly = false;
                    const prev = salInput.dataset.prevVal || '';
                    salInput.value = (prev && prev.toLowerCase() !== 'a combinar' && prev !== 'R$ 0,00') ? prev : '';
                    salInput.focus();
                }
            }
            return;
        }

        if (e.target.id === 'vagaStatusSwitch') {
            const hidden = document.getElementById('inputVagaStatusHidden');
            const label  = document.getElementById('vagaStatusLabel');
            const badge  = document.getElementById('badgeVagaStatusTopo');
            const isOn   = e.target.checked;

            if (hidden) hidden.value = isOn ? '1' : '0';
            if (label) {
                label.textContent = isOn ? 'Vaga Aberta (Ativa no Site)' : 'Encerrada / Pausada';
                label.className   = 'form-check-label fw-bold ms-1 ' + (isOn ? 'text-success' : 'text-warning');
            }
            if (badge) {
                badge.className = 'badge ' + (isOn
                    ? 'bg-success-subtle text-success border border-success-subtle'
                    : 'bg-warning-subtle text-warning border border-warning-subtle') + ' rounded-pill px-3 py-1';
                badge.innerHTML = '<i class="bi ' + (isOn ? 'bi-check-circle-fill' : 'bi-pause-circle-fill') + ' me-1"></i> ' + (isOn ? 'Vaga Aberta' : 'Encerrada / Pausada');
            }
            return;
        }

        if (e.target.id === 'vagaFotoInput') {
            const file = e.target.files && e.target.files[0];
            if (!file) return;

            if (!file.type.match('image.*')) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'warning', title: 'Formato Inválido', text: 'Selecione uma imagem JPG, PNG, GIF ou WEBP.' });
                }
                e.target.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = document.getElementById('vagaFotoPreviewImg');
                const meta = document.getElementById('vagaFotoMeta');
                if (img) img.src = ev.target.result;
                if (meta) meta.textContent = file.name + ' · ' + (file.size / 1024).toFixed(1) + ' KB (nova prévia)';
            };
            reader.readAsDataURL(file);
        }
    });

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('#formEditVaga');
        if (!form) return;
        e.preventDefault();
        e.stopPropagation();

        if (typeof window.jQuery !== 'undefined') {
            form.querySelectorAll('.ps-vaga-editor').forEach(function (el) {
                const $ed = window.jQuery(el);
                if ($ed.data('summernote')) {
                    try {
                        $ed.val($ed.summernote('code'));
                    } catch (err) {}
                }
            });
        }

        const btnMain = document.getElementById('btnSalvarVaga');
        const btnTop  = document.getElementById('btnSalvarVagaTopo');
        const origMain = btnMain ? btnMain.innerHTML : '';
        const origTop  = btnTop ? btnTop.innerHTML : '';

        if (btnMain) {
            btnMain.disabled = true;
            btnMain.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Salvando...';
        }
        if (btnTop) {
            btnTop.disabled = true;
            btnTop.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Salvando...';
        }

        const idInput = form.querySelector('input[name="id"]');
        const fd = new FormData(form);
        fd.append('action', 'edit_vaga_ajax');

        fetch('vagas-edit.php?id=' + encodeURIComponent(idInput ? idInput.value : ''), {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            if (btnMain) {
                btnMain.disabled = false;
                btnMain.innerHTML = origMain;
            }
            if (btnTop) {
                btnTop.disabled = false;
                btnTop.innerHTML = origTop;
            }

            if (data.status === 'success') {
                if (data.foto_url) {
                    const img = document.getElementById('vagaFotoPreviewImg');
                    const meta = document.getElementById('vagaFotoMeta');
                    const input = document.getElementById('vagaFotoInput');
                    if (img) img.src = data.foto_url;
                    if (meta && data.foto_name) meta.textContent = data.foto_name;
                    if (input) input.value = '';
                }
                if (window.toastr) {
                    toastr.success(data.message || 'Vaga atualizada com sucesso!', 'Salvo!');
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'success', title: 'Atualizada!', text: data.message, timer: 1400, showConfirmButton: false });
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Verifique os dados',
                        html: data.message || 'Não foi possível salvar a vaga.',
                        confirmButtonColor: '#0d6efd'
                    });
                } else if (window.toastr) {
                    toastr.error(data.message || 'Erro ao atualizar.');
                }
            }
        })
        .catch(err => {
            console.error(err);
            if (btnMain) {
                btnMain.disabled = false;
                btnMain.innerHTML = origMain;
            }
            if (btnTop) {
                btnTop.disabled = false;
                btnTop.innerHTML = origTop;
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Erro de Comunicação', text: 'Não foi possível comunicar com o servidor.' });
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        const btn = document.getElementById('btnSalvarVaga');
        if (!btn) return;
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            btn.click();
        }
    });
})();
</script>

<?php require_once('footer.php'); ?>
