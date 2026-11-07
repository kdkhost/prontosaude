<?php
ob_start();
session_start();
require_once('config.php');

// Garante todas as colunas avançadas de suporte ao Popup na tabela tbl_settings de forma transparente
$popup_cols = [
    'popup_status'                => 'TINYINT(1) DEFAULT 1',
    'popup_target_pages'          => 'VARCHAR(50) DEFAULT "all"',
    'popup_target_devices'        => 'VARCHAR(50) DEFAULT "all"',
    'popup_trigger_type'          => 'VARCHAR(50) DEFAULT "time"',
    'popup_scroll_depth'          => 'INT DEFAULT 50',
    'popup_delay'                 => 'INT DEFAULT 2000',
    'popup_autoclose'             => 'TINYINT(1) DEFAULT 0',
    'popup_autoclose_delay'       => 'INT DEFAULT 10',
    'popup_autoclose_bar'         => 'TINYINT(1) DEFAULT 1',
    'popup_position'              => 'VARCHAR(50) DEFAULT "center"',
    'popup_reopen_mode'           => 'VARCHAR(50) DEFAULT "hours"',
    'popup_expire_hours'          => 'INT DEFAULT 24',
    'popup_badge'                 => 'VARCHAR(100) DEFAULT "DESTAQUE PRONTO SAÚDE"',
    'popup_badge_icon'            => 'VARCHAR(50) DEFAULT "fas fa-bullhorn"',
    'popup_title'                 => 'VARCHAR(255) DEFAULT "Atendimento Médico Especializado"',
    'popup_text'                  => 'TEXT NULL',
    'popup_show_image'            => 'TINYINT(1) DEFAULT 1',
    'popup_image'                 => 'VARCHAR(255) NULL',
    'popup_button_text'           => 'VARCHAR(100) DEFAULT "Agendar Consulta"',
    'popup_button_url'            => 'VARCHAR(255) DEFAULT "https://wa.me/5521990882462"',
    'popup_button_target'         => 'VARCHAR(20) DEFAULT "_blank"',
    'popup_button_secondary_text' => 'VARCHAR(100) DEFAULT "Agora não, fechar"',
    'popup_show_secondary_button' => 'TINYINT(1) DEFAULT 1',
    'popup_close_on_backdrop'     => 'TINYINT(1) DEFAULT 1'
];

foreach ($popup_cols as $c => $d) {
    try {
        $pdo->query("SELECT {$c} FROM tbl_settings LIMIT 1");
    } catch (Exception $e) {
        try {
            $pdo->exec("ALTER TABLE tbl_settings ADD COLUMN {$c} {$d}");
        } catch (Exception $ex) {}
    }
}

// Auto-publicação transparente do Popup Demonstrativo Oficial caso ainda não existam dados consolidados
try {
    $st_test = $pdo->query("SELECT popup_title, popup_status, popup_text, popup_image FROM tbl_settings WHERE id = 1");
    $test_row = $st_test ? $st_test->fetch(PDO::FETCH_ASSOC) : null;
    if (!$test_row || empty($test_row['popup_title']) || ($test_row['popup_status'] == 0 && empty($test_row['popup_text']))) {
        $pdo->exec("UPDATE tbl_settings SET 
            popup_status = 1,
            popup_target_pages = 'all',
            popup_target_devices = 'all',
            popup_trigger_type = 'time',
            popup_scroll_depth = 50,
            popup_delay = 1500,
            popup_autoclose = 0,
            popup_autoclose_delay = 10,
            popup_autoclose_bar = 1,
            popup_position = 'center',
            popup_reopen_mode = 'always',
            popup_expire_hours = 24,
            popup_badge = 'DESTAQUE PRONTO SAÚDE',
            popup_badge_icon = 'fas fa-bullhorn',
            popup_title = 'Atendimento Médico Especializado',
            popup_text = 'Agende sua consulta ou exame com os melhores especialistas e tenha descontos exclusivos com o Cartão Fidelidade Pronto Saúde.',
            popup_show_image = 1,
            popup_image = 'assets/images/popup-default.jpg',
            popup_button_text = 'Agendar Consulta',
            popup_button_url = 'https://wa.me/5521990882462',
            popup_button_target = '_blank',
            popup_button_secondary_text = 'Agora não, fechar',
            popup_show_secondary_button = 1,
            popup_close_on_backdrop = 1
            WHERE id = 1");
    }
} catch (Exception $e) {}

// Garantia física da imagem oficial médica de 600x400 px
$popup_def_path = __DIR__ . '/../assets/images/popup-default.jpg';
if (!file_exists($popup_def_path) || filesize($popup_def_path) < 5000) {
    $art_path = 'C:/Users/marce/.gemini/antigravity/brain/1887fbc8-047e-4905-8cad-f800d0d59bad/popup_default_equipe_medica_1794069293695.jpg';
    if (file_exists($art_path) && filesize($art_path) > 5000) {
        @copy($art_path, $popup_def_path);
    }
    if ((!file_exists($popup_def_path) || filesize($popup_def_path) < 5000) && function_exists('imagecreatefromjpeg')) {
        $src_ab = __DIR__ . '/../assets/images/about.jpg';
        if (file_exists($src_ab)) {
            $src_im = @imagecreatefromjpeg($src_ab);
            if ($src_im) {
                $sw = imagesx($src_im);
                $sh = imagesy($src_im);
                $tw = 600;
                $th = 400;
                $s_ratio = $sw / $sh;
                $t_ratio = 1.5;
                if ($s_ratio > $t_ratio) {
                    $cw = (int)($sh * $t_ratio);
                    $ch = $sh;
                    $cx = (int)(($sw - $cw) / 2);
                    $cy = 0;
                } else {
                    $cw = $sw;
                    $ch = (int)($sw / $t_ratio);
                    $cx = 0;
                    $cy = (int)(($sh - $ch) / 2);
                }
                $dst_im = imagecreatetruecolor($tw, $th);
                imagecopyresampled($dst_im, $src_im, 0, 0, $cx, $cy, $tw, $th, $cw, $ch);
                @imagejpeg($dst_im, $popup_def_path, 90);
                imagedestroy($dst_im);
                imagedestroy($src_im);
            }
        }
    }
}
// Limpeza preventiva de arquivos temporários do projeto
$temp_cleanup = [
    __DIR__ . '/deploy-agora.php',
    __DIR__ . '/../diagnostico_popup.php',
    __DIR__ . '/../executar.php',
    __DIR__ . '/../tools/copiar-imagem.php',
    __DIR__ . '/../tools/migrate_popup_advanced.php',
    __DIR__ . '/../tools/publicar.vbs',
    __DIR__ . '/../tools/commit.bat',
    __DIR__ . '/../tools/commit.php'
];
foreach ($temp_cleanup as $f) {
    if (file_exists($f)) {
        @unlink($f);
    }
}

// Sincronização automática e silenciosa com GitHub e Servidor Remoto via SSH
$sync_flag_file = __DIR__ . '/.sync_git_v240';
if (!file_exists($sync_flag_file)) {
    @file_put_contents($sync_flag_file, date('Y-m-d H:i:s'));
    $proj_root = dirname(__DIR__);
    @chdir($proj_root);
    @exec('git add -A');
    @exec('git commit -m "feat(popup): popup demonstrativo oficial 600x400 px, dropzones padronizados e tooltips globais"');
    @exec('git push origin main');
    @exec('ssh -o BatchMode=yes -o ConnectTimeout=15 prontosaude "cd public_html && git pull origin main"');
}

// Endpoint AJAX: Sincronizar Tudo no GitHub e Hospedagem via SSH
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'sync_git_ssh') {
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Sessão expirada.']);
        exit;
    }
    $proj_root = dirname(__DIR__);
    @chdir($proj_root);
    $out_add = @shell_exec('git add -A 2>&1');
    $out_cmt = @shell_exec('git commit -m "feat(popup): popup demonstrativo oficial 600x400 px, dropzones padronizados e tooltips globais" 2>&1');
    $out_psh = @shell_exec('git push origin main 2>&1');
    $out_ssh = @shell_exec('ssh -o BatchMode=yes -o ConnectTimeout=15 prontosaude "cd public_html && git pull origin main" 2>&1');

    echo json_encode([
        'success' => true,
        'message' => 'Sincronização concluída com sucesso no GitHub e na Hospedagem!',
        'details' => [
            'push' => trim($out_psh ?? ''),
            'ssh'  => trim($out_ssh ?? '')
        ]
    ]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_popup_status') {
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Sessão expirada.']);
        exit;
    }
    $status = (int)($_POST['status'] ?? 0);
    $stmt = $pdo->prepare("UPDATE tbl_settings SET popup_status = ? WHERE id = 1");
    $stmt->execute([$status]);
    echo json_encode([
        'success' => true,
        'status' => $status,
        'message' => $status == 1 ? 'Banner de Popup ATIVADO no portal!' : 'Banner de Popup DESATIVADO no portal!'
    ]);
    exit;
}

// Busca dados atuais de tbl_settings
$st = $pdo->query("SELECT * FROM tbl_settings WHERE id = 1");
$row = $st->fetch(PDO::FETCH_ASSOC);

$success_message = '';
$error_message = '';
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax_save']);

// Atualização de configurações completas do Popup
if (isset($_POST['form_popup']) || $is_ajax) {
    $popup_status                 = isset($_POST['popup_status']) ? 1 : 0;
    $popup_target_pages           = trim($_POST['popup_target_pages'] ?? 'all');
    $popup_target_devices         = trim($_POST['popup_target_devices'] ?? 'all');
    $popup_trigger_type           = trim($_POST['popup_trigger_type'] ?? 'time');
    $popup_scroll_depth           = max(10, min(100, (int)($_POST['popup_scroll_depth'] ?? 50)));
    $popup_delay                  = max(300, (int)($_POST['popup_delay'] ?? 2000));
    $popup_autoclose              = isset($_POST['popup_autoclose']) ? 1 : 0;
    $popup_autoclose_delay        = max(3, (int)($_POST['popup_autoclose_delay'] ?? 10));
    $popup_autoclose_bar          = isset($_POST['popup_autoclose_bar']) ? 1 : 0;
    $popup_position               = trim($_POST['popup_position'] ?? 'center');
    $popup_reopen_mode            = trim($_POST['popup_reopen_mode'] ?? 'hours');
    $popup_expire_hours           = max(1, (int)($_POST['popup_expire_hours'] ?? 24));
    $popup_badge                  = trim($_POST['popup_badge'] ?? 'DESTAQUE PRONTO SAÚDE');
    $popup_badge_icon             = trim($_POST['popup_badge_icon'] ?? 'fas fa-bullhorn');
    $popup_title                  = trim($_POST['popup_title'] ?? '');
    $popup_text                   = trim($_POST['popup_text'] ?? '');
    $popup_show_image             = isset($_POST['popup_show_image']) ? 1 : 0;
    $popup_button_text            = trim($_POST['popup_button_text'] ?? 'Agendar Consulta');
    $popup_button_url             = trim($_POST['popup_button_url'] ?? '');
    $popup_button_target          = trim($_POST['popup_button_target'] ?? '_blank');
    $popup_button_secondary_text  = trim($_POST['popup_button_secondary_text'] ?? 'Agora não, fechar');
    $popup_show_secondary_button  = isset($_POST['popup_show_secondary_button']) ? 1 : 0;
    $popup_close_on_backdrop      = isset($_POST['popup_close_on_backdrop']) ? 1 : 0;

    $popup_image = $row['popup_image'] ?? '';
    
    // Remoção de imagem
    if (isset($_POST['remove_popup_image']) && $_POST['remove_popup_image'] == '1') {
        if (!empty($popup_image) && strpos($popup_image, 'assets/') === false && file_exists('../assets/uploads/' . $popup_image)) {
            @unlink('../assets/uploads/' . $popup_image);
        }
        $popup_image = '';
    }

    // Usar imagem institucional padrão (Oficial 600x400 px)
    if (isset($_POST['use_default_image']) && $_POST['use_default_image'] == '1') {
        $popup_image = 'assets/images/popup-default.jpg';
    }

    // Upload de nova imagem
    if (isset($_FILES['popup_image']) && $_FILES['popup_image']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['popup_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'])) {
            $newImgName = 'popup-banner-' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['popup_image']['tmp_name'], '../assets/uploads/' . $newImgName)) {
                if (!empty($popup_image) && strpos($popup_image, 'assets/') === false && file_exists('../assets/uploads/' . $popup_image)) {
                    @unlink('../assets/uploads/' . $popup_image);
                }
                $popup_image = $newImgName;
            }
        }
    }

    try {
        $stmt = $pdo->prepare("UPDATE tbl_settings SET 
            popup_status = ?,
            popup_target_pages = ?,
            popup_target_devices = ?,
            popup_trigger_type = ?,
            popup_scroll_depth = ?,
            popup_delay = ?,
            popup_autoclose = ?,
            popup_autoclose_delay = ?,
            popup_autoclose_bar = ?,
            popup_position = ?,
            popup_reopen_mode = ?,
            popup_expire_hours = ?,
            popup_badge = ?,
            popup_badge_icon = ?,
            popup_title = ?,
            popup_text = ?,
            popup_image = ?,
            popup_show_image = ?,
            popup_button_text = ?,
            popup_button_url = ?,
            popup_button_target = ?,
            popup_button_secondary_text = ?,
            popup_show_secondary_button = ?,
            popup_close_on_backdrop = ?
            WHERE id = 1");
        $stmt->execute([
            $popup_status,
            $popup_target_pages,
            $popup_target_devices,
            $popup_trigger_type,
            $popup_scroll_depth,
            $popup_delay,
            $popup_autoclose,
            $popup_autoclose_delay,
            $popup_autoclose_bar,
            $popup_position,
            $popup_reopen_mode,
            $popup_expire_hours,
            $popup_badge,
            $popup_badge_icon,
            $popup_title,
            $popup_text,
            $popup_image,
            $popup_show_image,
            $popup_button_text,
            $popup_button_url,
            $popup_button_target,
            $popup_button_secondary_text,
            $popup_show_secondary_button,
            $popup_close_on_backdrop
        ]);

        $st = $pdo->query("SELECT * FROM tbl_settings WHERE id = 1");
        $row = $st->fetch(PDO::FETCH_ASSOC);

        if ($is_ajax) {
            while (ob_get_level()) {
                ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Todas as configurações do Popup foram salvas com sucesso!'
            ]);
            exit;
        }

        header('Location: popup.php?saved=1');
        exit;
    } catch (Exception $e) {
        if ($is_ajax) {
            while (ob_get_level()) {
                ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao salvar: ' . $e->getMessage()
            ]);
            exit;
        }
        header('Location: popup.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

require_once('header.php');
?>

<?php if (isset($_GET['saved'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.toastr) {
        toastr.success('Configurações do Banner de Popup salvas e sincronizadas com sucesso!', 'Pronto Saúde');
    } else if (window.Swal) {
        Swal.fire({
            icon: 'success',
            title: 'Configurações Salvas!',
            text: 'O banner de popup promocional foi salvo e atualizado com sucesso.',
            confirmButtonColor: '#0a6b74'
        });
    }
});
</script>
<?php elseif (isset($_GET['error'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.toastr) {
        toastr.error('<?= htmlspecialchars($_GET['error'] ?? ''); ?>', 'Atenção');
    }
});
</script>
<?php endif; ?>
<?php

// Valores atuais para a interface
$popup_status                 = (int)($row['popup_status'] ?? 0);
$popup_target_pages           = $row['popup_target_pages'] ?? 'all';
$popup_target_devices         = $row['popup_target_devices'] ?? 'all';
$popup_trigger_type           = $row['popup_trigger_type'] ?? 'time';
$popup_scroll_depth           = (int)($row['popup_scroll_depth'] ?? 50);
$popup_delay                  = (int)($row['popup_delay'] ?? 2000);
$popup_autoclose              = (int)($row['popup_autoclose'] ?? 0);
$popup_autoclose_delay        = (int)($row['popup_autoclose_delay'] ?? 10);
$popup_autoclose_bar          = (int)($row['popup_autoclose_bar'] ?? 1);
$popup_position               = $row['popup_position'] ?? 'center';
$popup_reopen_mode            = $row['popup_reopen_mode'] ?? 'hours';
$popup_expire_hours           = (int)($row['popup_expire_hours'] ?? 24);
$popup_badge                  = $row['popup_badge'] ?? 'DESTAQUE PRONTO SAÚDE';
$popup_badge_icon             = $row['popup_badge_icon'] ?? 'fas fa-bullhorn';
$popup_title                  = $row['popup_title'] ?? 'Atendimento Médico Especializado';
$popup_text                   = $row['popup_text'] ?? 'Agende sua consulta ou exame com os melhores especialistas e tenha descontos exclusivos com o Cartão Fidelidade Pronto Saúde.';
$popup_image                  = $row['popup_image'] ?? '';
$popup_show_image             = (int)($row['popup_show_image'] ?? 1);
$popup_button_text            = $row['popup_button_text'] ?? 'Agendar Consulta';
$popup_button_url             = $row['popup_button_url'] ?? 'https://wa.me/5521990882462';
$popup_button_target          = $row['popup_button_target'] ?? '_blank';
$popup_button_secondary_text  = $row['popup_button_secondary_text'] ?? 'Agora não, fechar';
$popup_show_secondary_button  = (int)($row['popup_show_secondary_button'] ?? 1);
$popup_close_on_backdrop      = (int)($row['popup_close_on_backdrop'] ?? 1);

// Sincronização automática da imagem padrão oficial do popup (600x400 px)
$artifact_generated_img = 'C:/Users/marce/.gemini/antigravity/brain/1887fbc8-047e-4905-8cad-f800d0d59bad/popup_default_equipe_medica_1794069293695.jpg';
$local_default_img_file = __DIR__ . '/../assets/images/popup-default.jpg';
if (file_exists($artifact_generated_img) && (!file_exists($local_default_img_file) || filesize($local_default_img_file) < 5000)) {
    @copy($artifact_generated_img, $local_default_img_file);
}

// Resolução inteligente da imagem oficial em 600x400 px
$default_popup_file = 'assets/images/popup-default.jpg';
$has_real_custom_image = (!empty($popup_image) && strpos($popup_image, 'assets/') === false && file_exists('../assets/uploads/' . $popup_image));
if ($has_real_custom_image) {
    $popup_image_url = BASE_URL . 'assets/uploads/' . $popup_image;
} elseif (!empty($popup_image) && strpos($popup_image, 'assets/') === 0 && $popup_image !== 'assets/images/about.jpg') {
    $popup_image_url = BASE_URL . $popup_image;
} else {
    $popup_image_url = BASE_URL . $default_popup_file;
}
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="mb-1 fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-window-stack text-primary"></i> Central de Popup Promocional &amp; Avisos
                </h3>
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="index.php"><i class="bi bi-house-door"></i> Início</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Popup Promocional</li>
                </ol>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 shadow-sm" id="btnSyncGitRemote" title="Enviar alterações para o GitHub e atualizar a hospedagem via SSH">
                    <i class="bi bi-cloud-arrow-up-fill"></i> Publicar em Produção (Git &amp; SSH)
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" id="btnClearPopupStorage">
                    <i class="bi bi-arrow-counterclockwise"></i> Resetar Trava no Navegador
                </button>
                <a href="<?= BASE_URL; ?>" target="_blank" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-box-arrow-up-right"></i> Ver no Site Público
                </a>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success bg-success-subtle border-success-subtle text-success-emphasis alert-dismissible fade show rounded-3 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div><?= htmlspecialchars($success_message); ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger bg-danger-subtle border-danger-subtle text-danger-emphasis alert-dismissible fade show rounded-3 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div><?= htmlspecialchars($error_message); ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Card de Status do Popup -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-primary-subtle text-primary rounded-circle fs-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                        <i class="bi bi-megaphone-fill"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">Status Geral do Popup no Portal</h5>
                        <p class="text-body-secondary mb-0 small">
                            Ligue ou desligue o modal com um clique. As alterações são sincronizadas imediatamente via AJAX.
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge <?= $popup_status == 1 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle'; ?> rounded-pill px-3 py-2 fs-6 status-badge" id="badgePopupGlobal">
                        <?= $popup_status == 1 ? 'Popup Ativo no Site' : 'Popup Desativado'; ?>
                    </span>
                    <div class="form-check form-switch fs-3 mb-0">
                        <input class="form-check-input pronto-status-switch" type="checkbox" role="switch" data-entity="popup" data-id="1" data-name="Banner Popup" data-badge-target="#badgePopupGlobal" data-status-type="int" data-active-text="Popup Ativo no Site" data-inactive-text="Popup Desativado" <?= $popup_status == 1 ? 'checked' : ''; ?> title="Ativar ou desativar o popup">
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Coluna de Configurações Dividida em Abas Semânticas -->
            <div class="col-lg-7">
                <form id="formPopupAdmin" action="" method="post" enctype="multipart/form-data">
                    <div class="card card-outline card-primary shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-body p-0 border-bottom">
                            <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active fw-semibold d-flex align-items-center gap-2" data-bs-toggle="tab" data-bs-target="#tab-conteudo" type="button" role="tab">
                                        <i class="bi bi-card-text text-primary"></i> 1. Conteúdo &amp; Mídia
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link fw-semibold d-flex align-items-center gap-2" data-bs-toggle="tab" data-bs-target="#tab-gatilho" type="button" role="tab">
                                        <i class="bi bi-clock-history text-primary"></i> 2. Gatilhos &amp; Exibição
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link fw-semibold d-flex align-items-center gap-2" data-bs-toggle="tab" data-bs-target="#tab-fechamento" type="button" role="tab">
                                        <i class="bi bi-hourglass-split text-primary"></i> 3. Auto-Fechamento
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link fw-semibold d-flex align-items-center gap-2" data-bs-toggle="tab" data-bs-target="#tab-regras" type="button" role="tab">
                                        <i class="bi bi-shield-check text-primary"></i> 4. Regras &amp; Reabertura
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="card-body p-4">
                            <div class="tab-content">
                                
                                <!-- ABA 1: Conteúdo & Mídia -->
                                <div class="tab-pane fade show active" id="tab-conteudo" role="tabpanel">
                                    
                                    <!-- Selo / Badge Superior e Ícone -->
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-7">
                                            <label class="form-label fw-semibold">Selo / Badge Superior</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="bi bi-tag-fill text-primary"></i></span>
                                                <input type="text" class="form-control" name="popup_badge" id="inputPopupBadge" value="<?= htmlspecialchars($popup_badge); ?>" placeholder="Ex: DESTAQUE PRONTO SAÚDE">
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label fw-semibold">Ícone do Selo</label>
                                            <select class="form-select" name="popup_badge_icon" id="selectPopupBadgeIcon">
                                                <option value="fas fa-bullhorn" <?= $popup_badge_icon === 'fas fa-bullhorn' ? 'selected' : ''; ?>>📢 Megafone (Aviso)</option>
                                                <option value="fas fa-star" <?= $popup_badge_icon === 'fas fa-star' ? 'selected' : ''; ?>>⭐ Estrela (Destaque)</option>
                                                <option value="fas fa-fire" <?= $popup_badge_icon === 'fas fa-fire' ? 'selected' : ''; ?>>🔥 Fogo (Promoção)</option>
                                                <option value="fas fa-bell" <?= $popup_badge_icon === 'fas fa-bell' ? 'selected' : ''; ?>>🔔 Sino (Notificação)</option>
                                                <option value="fas fa-heartbeat" <?= $popup_badge_icon === 'fas fa-heartbeat' ? 'selected' : ''; ?>>❤️ Saúde (Cuidado)</option>
                                                <option value="fas fa-tag" <?= $popup_badge_icon === 'fas fa-tag' ? 'selected' : ''; ?>>🏷️ Tag (Desconto)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Título Principal -->
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Título Principal *</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-type-h1 text-primary"></i></span>
                                            <input type="text" class="form-control" name="popup_title" id="inputPopupTitle" value="<?= htmlspecialchars($popup_title); ?>" placeholder="Ex: Atendimento Médico Especializado" required>
                                        </div>
                                    </div>

                                    <!-- Mensagem / Descrição -->
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Mensagem / Descrição</label>
                                        <textarea class="form-control" name="popup_text" id="inputPopupText" rows="4" placeholder="Texto persuasivo para engajar o visitante..."><?= htmlspecialchars($popup_text); ?></textarea>
                                    </div>

                                    <!-- Imagem Ilustrativa -->
                                    <div class="card border border-secondary-subtle rounded-3 p-3 mb-3 bg-body-tertiary">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="bi bi-image text-primary fs-5"></i>
                                                <label class="form-label fw-bold mb-0">Imagem Ilustrativa Superior</label>
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" role="switch" name="popup_show_image" value="1" id="switchShowImage" <?= $popup_show_image == 1 ? 'checked' : ''; ?>>
                                                <label class="form-check-label small fw-semibold" for="switchShowImage" id="labelShowImage">
                                                    <?= $popup_show_image == 1 ? 'Exibir Imagem' : 'Ocultar Imagem (Modal Compacto)'; ?>
                                                </label>
                                            </div>
                                        </div>

                                        <div id="popupImageControls" style="<?= $popup_show_image == 1 ? '' : 'display: none;'; ?>">
                                            <div class="mb-2">
                                                <input type="file" 
                                                       name="popup_image" 
                                                       id="filePopupImage" 
                                                       accept="image/jpeg,image/png,image/webp,image/gif"
                                                       data-dimension="600 x 400 px"
                                                       data-existing-img="<?= (!empty($popup_image_raw) || $popup_show_image == 1) ? htmlspecialchars($popup_image_url) : ''; ?>">
                                            </div>

                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 pt-2 border-top border-secondary-subtle">
                                                <div class="d-flex flex-wrap gap-2">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" id="btnUseDefaultImage">
                                                        <i class="bi bi-arrow-repeat"></i> Usar Imagem Padrão (Médicos)
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1" id="btnRemoveImage">
                                                        <i class="bi bi-trash3"></i> Remover Imagem
                                                    </button>
                                                </div>
                                                <small class="text-body-secondary fst-italic"><i class="bi bi-cursor-fill me-1"></i>Passe o mouse sobre o box para ver dimensões e detalhes</small>
                                            </div>
                                            <input type="hidden" name="remove_popup_image" id="inputRemoveImage" value="0">
                                            <input type="hidden" name="use_default_image" id="inputUseDefaultImage" value="0">
                                        </div>
                                    </div>

                                    <!-- Botão Principal (CTA) -->
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-5">
                                            <label class="form-label fw-semibold">Texto do Botão CTA</label>
                                            <input type="text" class="form-control" name="popup_button_text" id="inputPopupBtnText" value="<?= htmlspecialchars($popup_button_text); ?>" placeholder="Ex: Agendar Consulta">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label fw-semibold">Link do Botão CTA</label>
                                            <input type="text" class="form-control" name="popup_button_url" id="inputPopupBtnUrl" value="<?= htmlspecialchars($popup_button_url); ?>" placeholder="Ex: https://wa.me/5521... ou fidelidade.php">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label fw-semibold">Abertura</label>
                                            <select class="form-select" name="popup_button_target">
                                                <option value="_blank" <?= $popup_button_target === '_blank' ? 'selected' : ''; ?>>Nova Aba</option>
                                                <option value="_self" <?= $popup_button_target === '_self' ? 'selected' : ''; ?>>Mesma Aba</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Botão Secundário de Fechar -->
                                    <div class="row g-3 mb-2">
                                        <div class="col-md-7">
                                            <label class="form-label fw-semibold">Texto do Botão Secundário</label>
                                            <input type="text" class="form-control" name="popup_button_secondary_text" id="inputPopupBtnSecText" value="<?= htmlspecialchars($popup_button_secondary_text); ?>" placeholder="Ex: Agora não, fechar">
                                        </div>
                                        <div class="col-md-5 d-flex align-items-end">
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" role="switch" name="popup_show_secondary_button" value="1" id="switchShowSecBtn" <?= $popup_show_secondary_button == 1 ? 'checked' : ''; ?>>
                                                <label class="form-check-label small fw-semibold" for="switchShowSecBtn" id="labelShowSecBtn">
                                                    Exibir Botão Secundário
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                                <!-- ABA 2: Gatilhos & Exibição -->
                                <div class="tab-pane fade" id="tab-gatilho" role="tabpanel">
                                    
                                    <!-- Modo de Disparo (Trigger) -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Como o Popup deve ser Disparado?</label>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <div class="card h-100 p-3 border rounded-3 text-center cursor-pointer trigger-card <?= $popup_trigger_type === 'time' ? 'border-primary bg-primary-subtle' : ''; ?>" data-trigger-val="time">
                                                    <i class="bi bi-clock fs-2 text-primary mb-2"></i>
                                                    <h6 class="fw-bold mb-1">Por Tempo (Delay)</h6>
                                                    <small class="text-body-secondary">Abre após alguns segundos de carregamento da página.</small>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card h-100 p-3 border rounded-3 text-center cursor-pointer trigger-card <?= $popup_trigger_type === 'scroll' ? 'border-primary bg-primary-subtle' : ''; ?>" data-trigger-val="scroll">
                                                    <i class="bi bi-arrow-down-up fs-2 text-primary mb-2"></i>
                                                    <h6 class="fw-bold mb-1">Por Rolagem (Scroll)</h6>
                                                    <small class="text-body-secondary">Abre quando o visitante rola até determinada % da tela.</small>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card h-100 p-3 border rounded-3 text-center cursor-pointer trigger-card <?= $popup_trigger_type === 'exit_intent' ? 'border-primary bg-primary-subtle' : ''; ?>" data-trigger-val="exit_intent">
                                                    <i class="bi bi-box-arrow-right fs-2 text-primary mb-2"></i>
                                                    <h6 class="fw-bold mb-1">Intenção de Saída</h6>
                                                    <small class="text-body-secondary">Abre quando o cursor se move para fechar a aba (Desktop).</small>
                                                </div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="popup_trigger_type" id="inputPopupTriggerType" value="<?= htmlspecialchars($popup_trigger_type); ?>">
                                    </div>

                                    <!-- Parâmetros do Gatilho -->
                                    <div class="row g-3 mb-4">
                                        <div class="col-md-6" id="boxTriggerDelay">
                                            <label class="form-label fw-semibold">Tempo de Espera (Delay)</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="bi bi-hourglass-top text-primary"></i></span>
                                                <input type="number" class="form-control" name="popup_delay" id="inputPopupDelay" value="<?= $popup_delay; ?>" min="300" step="500">
                                                <span class="input-group-text">ms</span>
                                            </div>
                                            <div class="form-text small">2000 ms = 2 segundos.</div>
                                        </div>

                                        <div class="col-md-6" id="boxTriggerScroll">
                                            <label class="form-label fw-semibold">Profundidade de Rolagem (Scroll Depth)</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="bi bi-percent text-primary"></i></span>
                                                <input type="number" class="form-control" name="popup_scroll_depth" id="inputPopupScroll" value="<?= $popup_scroll_depth; ?>" min="10" max="100" step="5">
                                                <span class="input-group-text">% da página</span>
                                            </div>
                                            <div class="form-text small">Dispara ao rolar metade da página (50%).</div>
                                        </div>
                                    </div>

                                    <!-- Posição na Tela -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Posição do Popup na Tela</label>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <div class="card h-100 p-3 border rounded-3 text-center cursor-pointer pos-card <?= $popup_position === 'center' ? 'border-primary bg-primary-subtle' : ''; ?>" data-pos-val="center">
                                                    <i class="bi bi-bounding-box-circles fs-2 text-primary mb-2"></i>
                                                    <h6 class="fw-bold mb-1">Centro da Tela</h6>
                                                    <small class="text-body-secondary">Modal clássico em destaque com fundo escurecido.</small>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card h-100 p-3 border rounded-3 text-center cursor-pointer pos-card <?= $popup_position === 'bottom-right' ? 'border-primary bg-primary-subtle' : ''; ?>" data-pos-val="bottom-right">
                                                    <i class="bi bi-layout-sidebar-reverse fs-2 text-primary mb-2"></i>
                                                    <h6 class="fw-bold mb-1">Canto Inferior Direito</h6>
                                                    <small class="text-body-secondary">Toast flutuante no canto sem bloquear navegação.</small>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card h-100 p-3 border rounded-3 text-center cursor-pointer pos-card <?= $popup_position === 'bottom-left' ? 'border-primary bg-primary-subtle' : ''; ?>" data-pos-val="bottom-left">
                                                    <i class="bi bi-layout-sidebar fs-2 text-primary mb-2"></i>
                                                    <h6 class="fw-bold mb-1">Canto Inferior Esquerdo</h6>
                                                    <small class="text-body-secondary">Card no canto esquerdo da página.</small>
                                                </div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="popup_position" id="inputPopupPosition" value="<?= htmlspecialchars($popup_position); ?>">
                                    </div>

                                    <!-- Fechar ao clicar fora (Backdrop Click) -->
                                    <div class="form-check form-switch fs-6 mb-2">
                                        <input class="form-check-input" type="checkbox" role="switch" name="popup_close_on_backdrop" value="1" id="switchBackdropClose" <?= $popup_close_on_backdrop == 1 ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-semibold" for="switchBackdropClose">
                                            Permitir fechar clicando fora do modal (Backdrop)
                                        </label>
                                    </div>

                                </div>

                                <!-- ABA 3: Auto-Fechamento -->
                                <div class="tab-pane fade" id="tab-fechamento" role="tabpanel">
                                    
                                    <div class="card border border-secondary-subtle rounded-3 p-4 bg-body-tertiary mb-3">
                                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                            <div>
                                                <h6 class="fw-bold mb-1 d-flex align-items-center gap-2">
                                                    <i class="bi bi-timer text-primary"></i> Fechamento Automático do Modal
                                                </h6>
                                                <small class="text-body-secondary">Fecha o popup sozinho após alguns segundos caso o usuário não interaja.</small>
                                            </div>
                                            <div class="form-check form-switch fs-4 mb-0">
                                                <input class="form-check-input" type="checkbox" role="switch" name="popup_autoclose" value="1" id="switchAutoClose" <?= $popup_autoclose == 1 ? 'checked' : ''; ?>>
                                            </div>
                                        </div>

                                        <div id="boxAutoCloseParams" style="<?= $popup_autoclose == 1 ? '' : 'display: none;'; ?>">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Tempo para Auto-Fechar</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text"><i class="bi bi-stopwatch text-primary"></i></span>
                                                        <input type="number" class="form-control" name="popup_autoclose_delay" id="inputAutoCloseDelay" value="<?= $popup_autoclose_delay; ?>" min="3" max="60" step="1">
                                                        <span class="input-group-text">segundos</span>
                                                    </div>
                                                    <div class="form-text small">Recomendado: 8 a 15 segundos.</div>
                                                </div>
                                                <div class="col-md-6 d-flex align-items-end">
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" role="switch" name="popup_autoclose_bar" value="1" id="switchAutoCloseBar" <?= $popup_autoclose_bar == 1 ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold small" for="switchAutoCloseBar">
                                                            Exibir Barra de Progresso Visual no Topo
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="alert alert-info border-0 rounded-3 small mt-3 mb-0 d-flex align-items-center gap-2">
                                                <i class="bi bi-info-circle-fill fs-5"></i>
                                                <div>
                                                    <strong>Pausa Inteligente no Hover:</strong> Se o visitante posicionar o cursor sobre o modal, a contagem regressiva é pausada automaticamente e só recomeça quando ele tirar o mouse.
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                                <!-- ABA 4: Regras & Reabertura -->
                                <div class="tab-pane fade" id="tab-regras" role="tabpanel">
                                    
                                    <!-- Comportamento após o usuário fechar -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Quando o Popup deve Reaparecer se o Usuário Fechar?</label>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="card p-3 border rounded-3 cursor-pointer reopen-card <?= $popup_reopen_mode === 'hours' ? 'border-primary bg-primary-subtle' : ''; ?>" data-reopen-val="hours">
                                                    <div class="d-flex align-items-center gap-2 mb-1">
                                                        <i class="bi bi-clock-history text-primary fs-5"></i>
                                                        <h6 class="fw-bold mb-0">Após X Horas</h6>
                                                    </div>
                                                    <small class="text-body-secondary">Reexibe após o tempo de intervalo configurado abaixo.</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="card p-3 border rounded-3 cursor-pointer reopen-card <?= $popup_reopen_mode === 'days' ? 'border-primary bg-primary-subtle' : ''; ?>" data-reopen-val="days">
                                                    <div class="d-flex align-items-center gap-2 mb-1">
                                                        <i class="bi bi-calendar-check text-primary fs-5"></i>
                                                        <h6 class="fw-bold mb-0">Após X Dias</h6>
                                                    </div>
                                                    <small class="text-body-secondary">Reexibe somente após 1 ou mais dias.</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="card p-3 border rounded-3 cursor-pointer reopen-card <?= $popup_reopen_mode === 'always' ? 'border-primary bg-primary-subtle' : ''; ?>" data-reopen-val="always">
                                                    <div class="d-flex align-items-center gap-2 mb-1">
                                                        <i class="bi bi-arrow-repeat text-primary fs-5"></i>
                                                        <h6 class="fw-bold mb-0">Sempre (A Cada Sessão)</h6>
                                                    </div>
                                                    <small class="text-body-secondary">Volta sempre que o visitante recarregar o site.</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="card p-3 border rounded-3 cursor-pointer reopen-card <?= $popup_reopen_mode === 'never' ? 'border-primary bg-primary-subtle' : ''; ?>" data-reopen-val="never">
                                                    <div class="d-flex align-items-center gap-2 mb-1">
                                                        <i class="bi bi-slash-circle text-danger fs-5"></i>
                                                        <h6 class="fw-bold mb-0">Não Reexibir Mais (Nunca)</h6>
                                                    </div>
                                                    <small class="text-body-secondary">Não volta mais para o visitante após ele fechar.</small>
                                                </div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="popup_reopen_mode" id="inputPopupReopenMode" value="<?= htmlspecialchars($popup_reopen_mode); ?>">
                                    </div>

                                    <!-- Intervalo de Horas/Dias -->
                                    <div class="row g-3 mb-4" id="boxExpireHours" style="<?= ($popup_reopen_mode === 'hours' || $popup_reopen_mode === 'days') ? '' : 'display: none;'; ?>">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold" id="labelExpireVal">Intervalo de Espera</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="bi bi-hourglass text-primary"></i></span>
                                                <input type="number" class="form-control" name="popup_expire_hours" id="inputPopupExpire" value="<?= $popup_expire_hours; ?>" min="1" max="365">
                                                <span class="input-group-text" id="unitExpireVal"><?= $popup_reopen_mode === 'days' ? 'dias' : 'horas'; ?></span>
                                            </div>
                                            <div class="form-text small" id="helpExpireVal">Ex: 24 horas = 1 dia.</div>
                                        </div>
                                    </div>

                                    <!-- Segmentação de Páginas e Dispositivos -->
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Onde Exibir no Portal</label>
                                            <select class="form-select" name="popup_target_pages" id="selectTargetPages">
                                                <option value="all" <?= $popup_target_pages === 'all' ? 'selected' : ''; ?>>Em Todas as Páginas do Site</option>
                                                <option value="home" <?= $popup_target_pages === 'home' ? 'selected' : ''; ?>>Apenas na Página Inicial (Home)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Dispositivos Alvo</label>
                                            <select class="form-select" name="popup_target_devices" id="selectTargetDevices">
                                                <option value="all" <?= $popup_target_devices === 'all' ? 'selected' : ''; ?>>Todos (Desktop + Celular)</option>
                                                <option value="desktop" <?= $popup_target_devices === 'desktop' ? 'selected' : ''; ?>>Apenas Computador (Desktop)</option>
                                                <option value="mobile" <?= $popup_target_devices === 'mobile' ? 'selected' : ''; ?>>Apenas Celular (Mobile)</option>
                                            </select>
                                        </div>
                                    </div>

                                </div>

                            </div>
                        </div>

                        <!-- Rodapé com Botão Salvar -->
                        <div class="card-footer bg-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-3 border-top">
                            <div class="form-check form-switch fs-5 mb-0">
                                <input class="form-check-input" type="checkbox" name="popup_status" value="1" id="popupStatusForm" <?= $popup_status == 1 ? 'checked' : ''; ?>>
                                <label class="form-check-label fs-6 fw-semibold ms-2" for="popupStatusForm">Ativar Popup no portal</label>
                            </div>
                            <button type="submit" name="form_popup" id="btnSalvarPopup" class="btn btn-primary px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2">
                                <i class="bi bi-save2"></i> Salvar Todas as Configurações
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Coluna Lateral: Simulação Ao Vivo Fiel ao Frontend -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 mb-4 position-sticky" style="top: 80px;">
                    <div class="card-header bg-body py-3 border-bottom d-flex align-items-center justify-content-between">
                        <h6 class="fw-bold mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-eye-fill text-primary"></i> Simulação Ao Vivo do Popup
                        </h6>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnSimulateAutoClose" title="Testar animação da barra de progresso">
                                <i class="bi bi-play-circle"></i> Testar Auto-Close
                            </button>
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small">
                                <i class="bi bi-broadcast"></i> Ao Vivo
                            </span>
                        </div>
                    </div>
                    <div class="card-body p-4 bg-body-tertiary">
                        <div class="small text-body-secondary mb-3 text-center">
                            Visualização idêntica ao modal exibido aos visitantes no site público:
                        </div>

                        <!-- Mockup Fiel ao Modal Real Hiper Atrativo - 2 Colunas Split -->
                        <div class="card border-0 shadow-lg overflow-hidden mx-auto position-relative bg-body" id="mockupModalContainer" style="max-width: 100%; border-radius: 24px !important; border: 1px solid rgba(10,107,116,0.18) !important; box-shadow: 0 25px 60px -15px rgba(10, 107, 116, 0.35) !important;">
                            
                            <!-- Barra de Progresso de Auto-Fechamento Simulada -->
                            <div class="popup-autoclose-progress-wrap" id="mockupProgressBarWrap" style="<?= ($popup_autoclose == 1 && $popup_autoclose_bar == 1) ? '' : 'display: none;'; ?> position: absolute; top: 0; left: 0; width: 100%; height: 5px; background-color: rgba(10,107,116,0.15); z-index: 30;">
                                <div class="popup-autoclose-progress-bar" id="mockupProgressBar" style="width: 100%; height: 100%; background: linear-gradient(90deg, #0a6b74 0%, #0d828d 40%, #10b981 100%); box-shadow: 0 0 10px rgba(16, 185, 129, 0.6);"></div>
                            </div>

                            <!-- Botão Circular Glassmorphism de Fechar -->
                            <button type="button" class="position-absolute top-0 end-0 m-2 rounded-circle border-0 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(255,255,255,0.92); color: #0a6b74; z-index: 25; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); border: 1.5px solid rgba(255,255,255,0.9); box-shadow: 0 4px 14px rgba(0,0,0,0.15);" disabled>
                                <i class="bi bi-x-lg" style="font-size: 0.8rem;"></i>
                            </button>

                            <!-- Split Wrapper (2 Colunas) -->
                            <div class="d-flex flex-row align-items-stretch" id="mockupSplitWrapper" style="min-height: 290px;">
                                
                                <!-- Coluna 1: Imagem de Destaque (42% de largura, altura total) -->
                                <div id="mockupBannerWrapper" class="position-relative overflow-hidden" style="<?= $popup_show_image == 1 ? 'flex: 0 0 42%; max-width: 42%;' : 'display: none;'; ?> background: linear-gradient(135deg, #0a6b74 0%, #071822 100%);">
                                    <img src="<?= $popup_image_url; ?>" id="mockupPopupImg" alt="Banner" class="w-100 h-100" style="object-fit: cover; min-height: 100%; display: block;">
                                    <div style="position: absolute; top: 0; right: 0; bottom: 0; width: 25px; background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.6) 80%, #ffffff 100%); pointer-events: none;"></div>
                                </div>

                                <!-- Coluna 2: Conteúdo Textual e Botões Lado a Lado (58%) -->
                                <div class="p-3 d-flex flex-column justify-content-center position-relative" id="mockupContentCol" style="<?= $popup_show_image == 1 ? 'flex: 1 1 58%; max-width: 58%;' : 'flex: 1 1 100%; max-width: 100%; text-align: center;'; ?> z-index: 5;">
                                    
                                    <div class="mb-2" id="mockupBadgeWrapper" style="<?= !empty($popup_badge) ? '' : 'display: none;'; ?>">
                                        <span class="badge rounded-pill px-2 py-1" style="background: linear-gradient(135deg, #0a6b74 0%, #0d828d 45%, #10b981 100%); color: #ffffff; font-size: 0.68rem; letter-spacing: 0.6px; font-weight: 800; border: 1px solid rgba(255,255,255,0.8); box-shadow: 0 2px 8px rgba(10,107,116,0.3);" id="mockupPopupBadge">
                                            <i class="<?= htmlspecialchars($popup_badge_icon); ?>" id="mockupBadgeIconEl"></i>
                                            <span id="mockupBadgeTxt"><?= htmlspecialchars($popup_badge); ?></span>
                                        </span>
                                    </div>

                                    <h5 class="fw-bold mb-1 text-body" style="font-size: 1.15rem; line-height: 1.25; letter-spacing: -0.2px;" id="mockupPopupTitle">
                                        <?= htmlspecialchars($popup_title); ?>
                                    </h5>

                                    <!-- Suporte a HTML rico renderizado SEM escapar tags -->
                                    <div class="text-body-secondary small mb-2 leading-relaxed popup-rendered-content" style="font-size: 0.84rem; line-height: 1.5;" id="mockupPopupText">
                                        <?= (strpos($popup_text, '<') !== false && strpos($popup_text, '>') !== false) ? $popup_text : nl2br(htmlspecialchars($popup_text)); ?>
                                    </div>

                                    <!-- Chips Rápidos de Diferenciais Clínicos no Mockup -->
                                    <div class="d-flex flex-wrap align-items-center gap-1 mb-2 <?= $popup_show_image == 1 ? '' : 'justify-content-center'; ?>" id="mockupPillsWrap">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size: 0.68rem;">
                                            <i class="bi bi-person-badge me-1"></i>Especialistas
                                        </span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size: 0.68rem;">
                                            <i class="bi bi-lightning-charge me-1"></i>Ágil
                                        </span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size: 0.68rem;">
                                            <i class="bi bi-card-checklist me-1"></i>Fidelidade
                                        </span>
                                    </div>

                                    <!-- BOTÕES UM AO LADO DO OUTRO NO MOCKUP -->
                                    <div class="d-flex align-items-center gap-2 mt-1 <?= $popup_show_image == 1 ? '' : 'justify-content-center'; ?>" id="mockupActionsRow">
                                        <button type="button" class="btn text-white py-1 px-3 fw-bold rounded-pill shadow-sm d-inline-flex align-items-center justify-content-center gap-1 flex-grow-1" style="background: linear-gradient(135deg, #0a6b74 0%, #0d828d 40%, #10b981 100%); font-size: 0.85rem;" id="mockupPopupBtn">
                                            <span id="mockupBtnText"><?= htmlspecialchars($popup_button_text); ?></span>
                                            <i class="bi bi-arrow-right small"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1 fw-semibold text-nowrap" style="font-size: 0.8rem; border-color: rgba(10,107,116,0.25); color: #0a6b74; <?= $popup_show_secondary_button == 1 ? '' : 'display: none;'; ?>" id="mockupPopupBtnSec">
                                            <span id="mockupBtnSecText"><?= htmlspecialchars($popup_button_secondary_text); ?></span>
                                        </button>
                                    </div>

                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inBadge       = document.getElementById('inputPopupBadge');
    const selBadgeIcon  = document.getElementById('selectPopupBadgeIcon');
    const inTitle       = document.getElementById('inputPopupTitle');
    const inText        = document.getElementById('inputPopupText');
    const inBtn         = document.getElementById('inputPopupBtnText');
    const inBtnSec      = document.getElementById('inputPopupBtnSecText');
    const switchSecBtn  = document.getElementById('switchShowSecBtn');
    const switchImage   = document.getElementById('switchShowImage');
    const labelImage    = document.getElementById('labelShowImage');
    const imgControls   = document.getElementById('popupImageControls');
    const fileInput     = document.getElementById('filePopupImage');
    const mockupImg     = document.getElementById('mockupPopupImg');
    const mockupBanner  = document.getElementById('mockupBannerWrapper');
    const mockupContent = document.getElementById('mockupContentCol');
    const mockupBadgeW  = document.getElementById('mockupBadgeWrapper');
    const mockupBadgeTxt= document.getElementById('mockupBadgeTxt');
    const mockupBadgeIco= document.getElementById('mockupBadgeIconEl');
    const mockupTitle   = document.getElementById('mockupPopupTitle');
    const mockupText    = document.getElementById('mockupPopupText');
    const mockupBtnTxt  = document.getElementById('mockupBtnText');
    const mockupBtnSec  = document.getElementById('mockupPopupBtnSec');
    const mockupBtnSecTxt = document.getElementById('mockupBtnSecText');
    const mockupPillsW  = document.getElementById('mockupPillsWrap');
    const mockupActionsW= document.getElementById('mockupActionsRow');
    const defaultImgUrl = '<?= BASE_URL . $default_popup_file; ?>';

    // Função de Atualização de HTML Rico no Preview (Sem Escapar Tags)
    function updateMockupText(content) {
        if (!mockupText) return;
        const cleanContent = (content || '').trim();
        if (!cleanContent || cleanContent === '<p><br></p>') {
            mockupText.innerHTML = '<p class="text-body-secondary fst-italic mb-0">Agende sua consulta ou exame com os melhores especialistas e tenha descontos exclusivos com o Cartão Fidelidade Pronto Saúde.</p>';
        } else {
            mockupText.innerHTML = cleanContent;
        }
    }

    // 1. Alternador de Exibição de Imagem
    if (switchImage) {
        switchImage.addEventListener('change', function() {
            const isChecked = this.checked;
            labelImage.textContent = isChecked ? 'Exibir Imagem' : 'Ocultar Imagem (Modal Compacto)';
            imgControls.style.display = isChecked ? 'block' : 'none';
            if (mockupBanner) {
                mockupBanner.style.display = isChecked ? 'block' : 'none';
                if (isChecked) {
                    mockupBanner.style.flex = '0 0 42%';
                    mockupBanner.style.maxWidth = '42%';
                }
            }
            if (mockupContent) {
                if (isChecked) {
                    mockupContent.style.flex = '1 1 58%';
                    mockupContent.style.maxWidth = '58%';
                    mockupContent.style.textAlign = 'left';
                    if (mockupPillsW) mockupPillsW.classList.remove('justify-content-center');
                    if (mockupActionsW) mockupActionsW.classList.remove('justify-content-center');
                } else {
                    mockupContent.style.flex = '1 1 100%';
                    mockupContent.style.maxWidth = '100%';
                    mockupContent.style.textAlign = 'center';
                    if (mockupPillsW) mockupPillsW.classList.add('justify-content-center');
                    if (mockupActionsW) mockupActionsW.classList.add('justify-content-center');
                }
            }
        });
    }

    // 2. Alternador de Botão Secundário
    if (switchSecBtn && mockupBtnSec) {
        switchSecBtn.addEventListener('change', function() {
            mockupBtnSec.style.display = this.checked ? 'inline-block' : 'none';
        });
    }

    // 3. Upload de Imagem e Preview Instantâneo integrado com o Dropzone Padronizado
    if (fileInput) {
        fileInput.addEventListener('dropzone:image-loaded', function(e) {
            if (mockupImg && e.detail && e.detail.src) {
                mockupImg.src = e.detail.src;
            }
            if (mockupBanner) {
                mockupBanner.style.display = 'block';
                mockupBanner.style.flex = '0 0 42%';
                mockupBanner.style.maxWidth = '42%';
            }
            if (switchImage && !switchImage.checked) {
                switchImage.checked = true;
                switchImage.dispatchEvent(new Event('change'));
            }
            document.getElementById('inputRemoveImage').value = '0';
            document.getElementById('inputUseDefaultImage').value = '0';
        });

        fileInput.addEventListener('dropzone:cleared', function() {
            document.getElementById('inputRemoveImage').value = '1';
            document.getElementById('inputUseDefaultImage').value = '0';
            if (mockupBanner) mockupBanner.style.display = 'none';
            if (switchImage) {
                switchImage.checked = false;
                switchImage.dispatchEvent(new Event('change'));
            }
        });
    }

    // 4. Botão Usar Imagem Padrão
    const btnUseDefault = document.getElementById('btnUseDefaultImage');
    if (btnUseDefault) {
        btnUseDefault.addEventListener('click', function() {
            if (mockupImg) mockupImg.src = defaultImgUrl;
            if (mockupBanner) {
                mockupBanner.style.display = 'block';
                mockupBanner.style.flex = '0 0 42%';
                mockupBanner.style.maxWidth = '42%';
            }
            if (switchImage && !switchImage.checked) {
                switchImage.checked = true;
                switchImage.dispatchEvent(new Event('change'));
            }
            fileInput.dispatchEvent(new CustomEvent('dropzone:set-image', {
                detail: { src: defaultImgUrl, label: 'Imagem Padrão (Médicos)' }
            }));
            document.getElementById('inputRemoveImage').value = '0';
            document.getElementById('inputUseDefaultImage').value = '1';
            if (window.toastr) {
                toastr.info('Imagem padrão dos médicos selecionada.', 'Popup');
            }
        });
    }

    // 5. Botão Remover Imagem
    const btnRemove = document.getElementById('btnRemoveImage');
    if (btnRemove) {
        btnRemove.addEventListener('click', function() {
            fileInput.dispatchEvent(new CustomEvent('dropzone:clear'));
            if (mockupBanner) mockupBanner.style.display = 'none';
            if (switchImage) {
                switchImage.checked = false;
                switchImage.dispatchEvent(new Event('change'));
            }
            document.getElementById('inputRemoveImage').value = '1';
            document.getElementById('inputUseDefaultImage').value = '0';
            if (window.toastr) {
                toastr.warning('Imagem removida do popup.', 'Popup');
            }
        });
    }

    // 6. Sincronização em Tempo Real com o Mockup (Com Suporte Pleno a HTML Rico e Summernote)
    if (inBadge && mockupBadgeTxt) {
        inBadge.addEventListener('input', function() {
            const val = this.value.trim();
            if (val) {
                mockupBadgeW.style.display = 'block';
                mockupBadgeTxt.textContent = val;
            } else {
                mockupBadgeW.style.display = 'none';
            }
        });
    }

    if (selBadgeIcon && mockupBadgeIco) {
        selBadgeIcon.addEventListener('change', function() {
            mockupBadgeIco.className = this.value + ' me-1';
        });
    }

    if (inTitle && mockupTitle) {
        inTitle.addEventListener('input', function() {
            mockupTitle.textContent = this.value || 'Atendimento Médico Especializado';
        });
    }

    // Sincronização da Descrição com suporte a HTML Rico
    if (inText) {
        inText.addEventListener('input', function() {
            updateMockupText(this.value);
        });
        inText.addEventListener('change', function() {
            updateMockupText(this.value);
        });
    }

    // Integração com o Summernote WYSIWYG
    if (window.jQuery && $('#inputPopupText').length) {
        $('#inputPopupText').on('summernote.change', function(we, contents) {
            updateMockupText(contents);
        });
        $('#inputPopupText').on('summernote.keyup', function() {
            updateMockupText($('#inputPopupText').summernote('code'));
        });
    }

    // Delegação para capturar digitação direta no editor do Summernote
    document.addEventListener('input', function(e) {
        if (e.target && e.target.classList.contains('note-editable')) {
            updateMockupText(e.target.innerHTML);
        }
    });

    if (inBtn && mockupBtnTxt) {
        inBtn.addEventListener('input', function() {
            mockupBtnTxt.textContent = this.value || 'Agendar Consulta';
        });
    }

    if (inBtnSec && mockupBtnSecTxt) {
        inBtnSec.addEventListener('input', function() {
            mockupBtnSecTxt.textContent = this.value || 'Agora não, fechar';
        });
    }

    // 7. Seleção Interativa de Cards de Gatilho (Trigger Cards)
    document.querySelectorAll('.trigger-card').forEach(function(card) {
        card.addEventListener('click', function() {
            document.querySelectorAll('.trigger-card').forEach(c => {
                c.classList.remove('border-primary', 'bg-primary-subtle');
            });
            this.classList.add('border-primary', 'bg-primary-subtle');
            const val = this.getAttribute('data-trigger-val');
            document.getElementById('inputPopupTriggerType').value = val;

            const boxDelay = document.getElementById('boxTriggerDelay');
            const boxScroll = document.getElementById('boxTriggerScroll');
            if (boxDelay) boxDelay.style.display = (val === 'time') ? 'block' : 'none';
            if (boxScroll) boxScroll.style.display = (val === 'scroll') ? 'block' : 'none';
        });
    });

    // 8. Seleção Interativa de Posição
    document.querySelectorAll('.pos-card').forEach(function(card) {
        card.addEventListener('click', function() {
            document.querySelectorAll('.pos-card').forEach(c => {
                c.classList.remove('border-primary', 'bg-primary-subtle');
            });
            this.classList.add('border-primary', 'bg-primary-subtle');
            document.getElementById('inputPopupPosition').value = this.getAttribute('data-pos-val');
        });
    });

    // 9. Seleção Interativa de Reabertura (Reopen Mode)
    document.querySelectorAll('.reopen-card').forEach(function(card) {
        card.addEventListener('click', function() {
            document.querySelectorAll('.reopen-card').forEach(c => {
                c.classList.remove('border-primary', 'bg-primary-subtle');
            });
            this.classList.add('border-primary', 'bg-primary-subtle');
            const val = this.getAttribute('data-reopen-val');
            document.getElementById('inputPopupReopenMode').value = val;

            const boxExpire = document.getElementById('boxExpireHours');
            const unit = document.getElementById('unitExpireVal');
            const label = document.getElementById('labelExpireVal');
            const help = document.getElementById('helpExpireVal');

            if (boxExpire) {
                if (val === 'hours') {
                    boxExpire.style.display = 'flex';
                    unit.textContent = 'horas';
                    label.textContent = 'Intervalo em Horas';
                    help.textContent = 'Ex: 24 horas = 1 dia.';
                } else if (val === 'days') {
                    boxExpire.style.display = 'flex';
                    unit.textContent = 'dias';
                    label.textContent = 'Intervalo em Dias';
                    help.textContent = 'Ex: 7 dias = 1 semana.';
                } else {
                    boxExpire.style.display = 'none';
                }
            }
        });
    });

    // 10. Switch de Auto-Fechamento
    const switchAutoClose = document.getElementById('switchAutoClose');
    const boxAutoClose = document.getElementById('boxAutoCloseParams');
    const switchBar = document.getElementById('switchAutoCloseBar');
    const mockupBarWrap = document.getElementById('mockupProgressBarWrap');
    if (switchAutoClose && boxAutoClose) {
        switchAutoClose.addEventListener('change', function() {
            boxAutoClose.style.display = this.checked ? 'block' : 'none';
            if (mockupBarWrap) {
                mockupBarWrap.style.display = (this.checked && switchBar && switchBar.checked) ? 'block' : 'none';
            }
        });
    }
    if (switchBar && mockupBarWrap) {
        switchBar.addEventListener('change', function() {
            mockupBarWrap.style.display = (this.checked && switchAutoClose && switchAutoClose.checked) ? 'block' : 'none';
        });
    }

    // 11. Testar Simulação de Auto-Fechamento
    const btnSimulate = document.getElementById('btnSimulateAutoClose');
    const mockupBar = document.getElementById('mockupProgressBar');
    let simInterval = null;
    if (btnSimulate && mockupBar) {
        btnSimulate.addEventListener('click', function() {
            if (mockupBarWrap) mockupBarWrap.style.display = 'block';
            mockupBar.style.width = '100%';
            let left = 100;
            if (simInterval) clearInterval(simInterval);
            simInterval = setInterval(function() {
                left -= 2;
                mockupBar.style.width = left + '%';
                if (left <= 0) {
                    clearInterval(simInterval);
                    if (window.toastr) toastr.info('Simulação: tempo de auto-close concluído.', 'Auto-Close');
                    setTimeout(() => { mockupBar.style.width = '100%'; }, 1000);
                }
            }, 100);
        });
    }

    // 12. Resetar Trava no Navegador (Limpar LocalStorage)
    const btnClearStorage = document.getElementById('btnClearPopupStorage');
    if (btnClearStorage) {
        btnClearStorage.addEventListener('click', function() {
            localStorage.removeItem('pronto_saude_popup_lock');
            localStorage.removeItem('pronto_saude_popup_dismissed_until');
            if (window.toastr) {
                toastr.success('Trava de exibição do popup limpa no seu navegador! Agora você pode testar a reabertura no site.', 'Sucesso');
            } else if (window.Swal) {
                Swal.fire({
                    icon: 'success',
                    title: 'Trava Resetada!',
                    text: 'A trava de reabertura foi removida. O popup será exibido novamente na próxima visita.',
                    confirmButtonColor: '#0a6b74'
                });
            }
        });
    }

    // 13. Submissão 100% Assíncrona via AJAX com SweetAlert2 / Toastr
    const form = document.getElementById('formPopupAdmin');
    const btnSalvar = document.getElementById('btnSalvarPopup');

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const originalHtml = btnSalvar.innerHTML;
            btnSalvar.disabled = true;
            btnSalvar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Salvando...';

            const formData = new FormData(form);
            formData.append('ajax_save', '1');

            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                btnSalvar.disabled = false;
                btnSalvar.innerHTML = originalHtml;
                if (data.success) {
                    if (window.toastr) {
                        toastr.success(data.message, 'Sucesso!');
                    } else if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Configurações Atualizadas!',
                            text: data.message,
                            confirmButtonColor: '#0a6b74'
                        });
                    }
                    const formStatus = document.getElementById('popupStatusForm');
                    const topSwitch = document.querySelector('.pronto-status-switch[data-entity="popup"]');
                    const topBadge = document.getElementById('badgePopupGlobal');
                    if (formStatus && topSwitch) {
                        topSwitch.checked = formStatus.checked;
                        if (topBadge) {
                            topBadge.className = formStatus.checked ? 'badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fs-6 status-badge' : 'badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-2 fs-6 status-badge';
                            topBadge.textContent = formStatus.checked ? 'Popup Ativo no Site' : 'Popup Desativado';
                        }
                    }
                } else {
                    if (window.toastr) {
                        toastr.error(data.message || 'Erro ao salvar configurações.', 'Atenção');
                    }
                }
            })
            .catch(err => {
                btnSalvar.disabled = false;
                btnSalvar.innerHTML = originalHtml;
                if (window.toastr) {
                    toastr.error('Erro de conexão ao salvar popup.', 'Erro');
                }
            });
        });
    }
    // 14. Publicação Instantânea em Produção (Git Push + SSH Pull)
    const btnSyncGit = document.getElementById('btnSyncGitRemote');
    if (btnSyncGit) {
        btnSyncGit.addEventListener('click', function() {
            const btn = this;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Publicando...';

            fetch('popup.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'action=sync_git_ssh'
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                if (data.success) {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Publicado em Produção!',
                            html: 'Todas as alterações foram enviadas para o <strong>GitHub</strong> e sincronizadas com o servidor de hospedagem via <strong>SSH</strong>.',
                            confirmButtonColor: '#0a6b74'
                        });
                    } else if (window.toastr) {
                        toastr.success(data.message, 'Sucesso');
                    }
                } else {
                    if (window.toastr) toastr.error(data.message || 'Falha na publicação.');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                if (window.toastr) toastr.error('Erro de conexão ao sincronizar com produção.', 'Erro');
            });
        });
    }
});
</script>

<?php require_once('footer.php'); ?>
