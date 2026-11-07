<?php
/**
 * Componente Avançado & Hiper Atrativo de Popup Promocional da Clínica (Frontend)
 * Design Hospitalar Premium Split-Screen de 2 Colunas, Gradientes Vivos e Micro-interações
 * 100% Parametrizável via Painel Administrativo em /admin/popup.php
 * UTF-8 No BOM
 */
if (($popup_status ?? 0) != 1) {
    return;
}

// 1. Filtragem por Página Alvo
$p_target_pages = $popup_target_pages ?? 'all';
if ($p_target_pages === 'home') {
    $cur_script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $cur_uri    = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $is_home    = ($cur_script === 'index.php' && (empty($cur_uri) || $cur_uri === 'index.php' || $cur_uri === 'prontosaude'));
    if (!$is_home) {
        return;
    }
}

// 2. Parâmetros do Modal e Conteúdo
$p_badge         = trim($popup_badge ?? 'DESTAQUE PRONTO SAÚDE');
$p_badge_icon    = trim($popup_badge_icon ?? 'fas fa-bullhorn');
$p_title         = trim($popup_title ?? '');
$p_text          = trim($popup_text ?? '');
$p_show_img      = (int)($popup_show_image ?? 1);
$p_image         = ($p_show_img == 1) ? trim($popup_image ?? '') : '';
$p_btn_txt       = trim($popup_button_text ?? 'Agendar Consulta');
$p_btn_url       = trim($popup_button_url ?? '');
$p_btn_target    = ($popup_button_target ?? '_blank') === '_self' ? '_self' : '_blank';
$p_btn_sec_txt   = trim($popup_button_secondary_text ?? 'Agora não, fechar');
$p_show_sec_btn  = (int)($popup_show_secondary_button ?? 1);
$p_backdrop_clos = (int)($popup_close_on_backdrop ?? 1);

// 3. Parâmetros de Gatilho e Comportamento
$p_devices       = $popup_target_devices ?? 'all';
$p_trigger       = $popup_trigger_type ?? 'time';
$p_scroll_depth  = max(10, min(100, (int)($popup_scroll_depth ?? 50)));
$p_delay         = max(300, (int)($popup_delay ?? 2000));
$p_autoclose     = (int)($popup_autoclose ?? 0);
$p_autoclose_sec = max(3, (int)($popup_autoclose_delay ?? 10));
$p_autoclose_bar = (int)($popup_autoclose_bar ?? 1);
$p_position      = in_array($popup_position ?? '', ['bottom-right', 'bottom-left']) ? $popup_position : 'center';
$p_reopen_mode   = $popup_reopen_mode ?? 'hours';
$p_expire_val    = max(1, (int)($popup_expire_hours ?? 24));

// Se não houver nem título, nem texto, nem imagem, nada a exibir
if (empty($p_title) && empty($p_text) && empty($p_image)) {
    return;
}

$is_external_btn = (!empty($p_btn_url) && (strpos($p_btn_url, 'http://') === 0 || strpos($p_btn_url, 'https://') === 0 || strpos($p_btn_url, 'wa.me') !== false));
$btn_rel = ($p_btn_target === '_blank') ? 'rel="noopener noreferrer"' : '';
$is_floating = ($p_position === 'bottom-right' || $p_position === 'bottom-left');
$has_image = !empty($p_image);
?>

<!-- Estilos Dinâmicos e Hiper Atraentes do Popup Promocional de 2 Colunas -->
<style>
/* Backdrop com Desfoque Hospitalar de Vidro */
.modal-backdrop.show:not(.ps-floating-backdrop) {
    background-color: rgba(7, 24, 34, 0.78) !important;
    backdrop-filter: blur(10px) !important;
    -webkit-backdrop-filter: blur(10px) !important;
}

#modalPopupPromocional .modal-dialog {
    transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.4s ease;
}

/* Modal Central Clássico - Split 2 Colunas Landscape */
#modalPopupPromocional.ps-pos-center .modal-dialog {
    max-width: <?= $has_image ? '860px' : '560px'; ?>;
    width: 95%;
    margin: 1.75rem auto;
}

/* Modais Flutuantes (Toast / Cantos) */
#modalPopupPromocional.ps-pos-bottom-right .modal-dialog,
#modalPopupPromocional.ps-pos-bottom-left .modal-dialog {
    position: fixed;
    bottom: 24px;
    z-index: 1080;
    max-width: 520px;
    width: calc(100% - 32px);
    margin: 0;
}
#modalPopupPromocional.ps-pos-bottom-right .modal-dialog {
    right: 24px;
    left: auto;
}
#modalPopupPromocional.ps-pos-bottom-left .modal-dialog {
    left: 24px;
    right: auto;
}

#modalPopupPromocional.ps-pos-bottom-right,
#modalPopupPromocional.ps-pos-bottom-left {
    pointer-events: none;
}
#modalPopupPromocional.ps-pos-bottom-right .modal-dialog,
#modalPopupPromocional.ps-pos-bottom-left .modal-dialog {
    pointer-events: auto;
}
.modal-backdrop.ps-floating-backdrop {
    display: none !important;
}

/* Container Card com Moldura Premium */
#modalPopupPromocional .modal-content {
    border-radius: 26px !important;
    overflow: hidden;
    border: 1px solid rgba(10, 107, 116, 0.18) !important;
    box-shadow: 0 30px 85px -15px rgba(10, 107, 116, 0.42), 0 20px 45px -20px rgba(0, 0, 0, 0.35) !important;
    background: linear-gradient(180deg, #ffffff 0%, #fbfdfd 100%) !important;
    color: #1e293b;
    position: relative;
}

/* Barra de Auto-Fechamento Superior Neon */
.popup-autoclose-progress-wrap {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background-color: rgba(10, 107, 116, 0.12);
    z-index: 30;
    overflow: hidden;
}
.popup-autoclose-progress-bar {
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, #0a6b74 0%, #0d828d 40%, #10b981 100%);
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.6);
    transform-origin: left;
    transition: width 0.1s linear;
}

/* Botão Circular Flutuante de Fechar (Glassmorphism de Alta Precisão) */
#modalPopupPromocional .popup-close-circle {
    position: absolute;
    top: 14px;
    right: 14px;
    z-index: 25;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.94) !important;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    color: #0a6b74 !important;
    border: 1.5px solid rgba(255, 255, 255, 0.95) !important;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.16) !important;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
    cursor: pointer;
}
#modalPopupPromocional .popup-close-circle:hover {
    background: #0a6b74 !important;
    color: #ffffff !important;
    transform: rotate(90deg) scale(1.12);
    box-shadow: 0 6px 20px rgba(10, 107, 116, 0.45) !important;
}

/* Layout Split de 2 Colunas */
.popup-split-wrapper {
    display: flex;
    flex-direction: row;
    align-items: stretch;
    min-height: <?= $has_image ? '440px' : 'auto'; ?>;
}

/* Coluna 1: Imagem de Destaque */
.popup-split-col-media {
    flex: 0 0 45%;
    max-width: 45%;
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #0a6b74 0%, #071822 100%);
}
.popup-split-img {
    width: 100%;
    height: 100%;
    min-height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.65s cubic-bezier(0.16, 1, 0.3, 1);
}
.popup-split-col-media:hover .popup-split-img {
    transform: scale(1.05);
}
/* Máscara de Degradê Suave para fundir a foto com o conteúdo */
.popup-split-col-media::after {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    width: 40px;
    background: linear-gradient(90deg, rgba(255, 255, 255, 0) 0%, rgba(255, 255, 255, 0.6) 80%, #ffffff 100%);
    pointer-events: none;
}

/* Coluna 2: Conteúdo e Interações */
.popup-split-col-body {
    flex: 1 1 55%;
    max-width: 55%;
    padding: 2.5rem 2.25rem 2.25rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
    z-index: 5;
}
.popup-split-wrapper.no-image .popup-split-col-body {
    flex: 1 1 100%;
    max-width: 100%;
    text-align: center;
    padding: 2.75rem 2.5rem 2.5rem;
}

/* Selo / Badge Superior */
.popup-badge {
    background: linear-gradient(135deg, #0a6b74 0%, #0d828d 45%, #10b981 100%);
    color: #ffffff !important;
    font-size: 0.74rem;
    font-weight: 800;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    padding: 0.42rem 1.15rem;
    border-radius: 50rem;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    box-shadow: 0 4px 15px rgba(10, 107, 116, 0.35);
    border: 1.5px solid rgba(255, 255, 255, 0.85);
}

/* Título */
.popup-title {
    font-weight: 800;
    font-size: 1.6rem;
    line-height: 1.25;
    letter-spacing: -0.4px;
    color: #072227;
    margin-top: 0.85rem;
    margin-bottom: 0.75rem;
}

/* Descrição Renderizada (Suporte Pleno a HTML Rico do Summernote) */
.popup-desc {
    font-size: 0.96rem;
    line-height: 1.65;
    color: #475569;
    margin-bottom: 1.2rem;
}
.popup-desc p:last-child {
    margin-bottom: 0;
}
.popup-desc strong, .popup-desc b {
    color: #0f172a;
    font-weight: 700;
}

/* Chips de Diferenciais Clínicos */
.popup-feature-pills {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1.35rem;
}
.popup-split-wrapper.no-image .popup-feature-pills {
    justify-content: center;
}
.popup-feature-pill {
    font-size: 0.76rem;
    font-weight: 700;
    color: #0a6b74;
    background-color: #f0f9fa;
    border: 1px solid rgba(10, 107, 116, 0.16);
    padding: 0.28rem 0.8rem;
    border-radius: 50rem;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    box-shadow: 0 2px 6px rgba(10, 107, 116, 0.06);
}

/* =======================================================
   BOTÕES UM AO LADO DO OUTRO (Horizontal Flex Grid)
   ======================================================= */
.popup-actions-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-top: 0.5rem;
    width: 100%;
}
.popup-split-wrapper.no-image .popup-actions-row {
    justify-content: center;
}

/* Botão CTA Principal */
@keyframes psShimmerAnim {
    0% { transform: translateX(-120%) skewX(-20deg); }
    30% { transform: translateX(220%) skewX(-20deg); }
    100% { transform: translateX(220%) skewX(-20deg); }
}

.btn-popup-cta {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #0a6b74 0%, #0d828d 40%, #10b981 100%);
    color: #ffffff !important;
    border: none;
    border-radius: 50rem;
    padding: 0.85rem 1.75rem;
    font-weight: 700;
    font-size: 1rem;
    letter-spacing: 0.2px;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    text-decoration: none;
    flex: 1 1 auto;
    min-width: 160px;
    box-shadow: 0 10px 26px -4px rgba(10, 107, 116, 0.48), 0 4px 12px -2px rgba(16, 185, 129, 0.35);
}
.btn-popup-cta::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 50%;
    height: 100%;
    background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.35) 50%, rgba(255,255,255,0) 100%);
    animation: psShimmerAnim 4s infinite ease-in-out;
}
.btn-popup-cta:hover {
    background: linear-gradient(135deg, #0d828d 0%, #0a6b74 50%, #059669 100%);
    transform: translateY(-2px);
    box-shadow: 0 14px 32px -4px rgba(10, 107, 116, 0.6), 0 6px 16px -2px rgba(16, 185, 129, 0.45);
}
.btn-popup-cta i {
    transition: transform 0.25s ease;
}
.btn-popup-cta:hover i {
    transform: translateX(4px);
}

/* Botão Secundário - Estilo Outline Moderno Lado a Lado */
.btn-popup-dismiss-btn {
    color: #0a6b74 !important;
    background: rgba(10, 107, 116, 0.05);
    border: 1.5px solid rgba(10, 107, 116, 0.22);
    border-radius: 50rem;
    font-size: 0.92rem;
    font-weight: 700;
    padding: 0.82rem 1.4rem;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.25s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    white-space: nowrap;
    flex: 0 0 auto;
}
.btn-popup-dismiss-btn:hover {
    color: #07383d !important;
    background: rgba(10, 107, 116, 0.12);
    border-color: rgba(10, 107, 116, 0.45);
    transform: translateY(-1px);
}

/* =======================================================
   RESPONSIVIDADE MOBILE (< 768px)
   ======================================================= */
@media (max-width: 767.98px) {
    .popup-split-wrapper {
        flex-direction: column;
        min-height: auto;
    }
    .popup-split-col-media {
        flex: 0 0 auto;
        max-width: 100%;
        height: 190px;
        min-height: 190px;
    }
    .popup-split-col-media::after {
        top: auto;
        bottom: 0;
        left: 0;
        right: 0;
        width: 100%;
        height: 40px;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0) 0%, rgba(255, 255, 255, 0.7) 70%, #ffffff 100%);
    }
    .popup-split-col-body {
        flex: 1 1 auto;
        max-width: 100%;
        padding: 1.6rem 1.4rem 1.6rem;
        text-align: center;
    }
    .popup-title {
        font-size: 1.35rem;
    }
    .popup-feature-pills {
        justify-content: center;
    }
    .popup-actions-row {
        flex-direction: column;
        gap: 0.6rem;
    }
    .btn-popup-cta,
    .btn-popup-dismiss-btn {
        width: 100%;
    }
}

/* =======================================================
   MODO ESCURO (DARK THEME NATIVO)
   ======================================================= */
[data-bs-theme="dark"] #modalPopupPromocional .modal-content {
    background: linear-gradient(180deg, #0d1b24 0%, #07131a 100%) !important;
    border-color: rgba(16, 185, 129, 0.28) !important;
    color: #f1f5f9;
}
[data-bs-theme="dark"] .popup-split-col-media::after {
    background: linear-gradient(90deg, rgba(13, 27, 36, 0) 0%, rgba(13, 27, 36, 0.7) 80%, #0d1b24 100%);
}
@media (max-width: 767.98px) {
    [data-bs-theme="dark"] .popup-split-col-media::after {
        background: linear-gradient(180deg, rgba(13, 27, 36, 0) 0%, rgba(13, 27, 36, 0.8) 70%, #0d1b24 100%);
    }
}
[data-bs-theme="dark"] .popup-title {
    color: #ffffff;
}
[data-bs-theme="dark"] .popup-desc {
    color: #cbd5e1;
}
[data-bs-theme="dark"] .popup-desc strong,
[data-bs-theme="dark"] .popup-desc b {
    color: #f8fafc;
}
[data-bs-theme="dark"] .popup-feature-pill {
    background-color: rgba(10, 107, 116, 0.3);
    color: #87cca4;
    border-color: rgba(16, 185, 129, 0.35);
}
[data-bs-theme="dark"] #modalPopupPromocional .popup-close-circle {
    background: rgba(13, 27, 36, 0.94) !important;
    color: #ffffff !important;
    border-color: rgba(255, 255, 255, 0.2) !important;
}
[data-bs-theme="dark"] .btn-popup-dismiss-btn {
    background: rgba(255, 255, 255, 0.08);
    border-color: rgba(255, 255, 255, 0.2);
    color: #e2e8f0 !important;
}
[data-bs-theme="dark"] .btn-popup-dismiss-btn:hover {
    background: rgba(255, 255, 255, 0.16);
    color: #ffffff !important;
    border-color: rgba(255, 255, 255, 0.35);
}
</style>

<!-- Modal Bootstrap 5 do Popup Promocional de 2 Colunas -->
<div class="modal fade ps-pos-<?= htmlspecialchars($p_position); ?>" id="modalPopupPromocional" tabindex="-1" aria-labelledby="modalPopupPromocionalLabel" aria-hidden="true" data-bs-backdrop="<?= ($p_backdrop_clos == 1 && !$is_floating) ? 'true' : ($is_floating ? 'false' : 'static'); ?>" data-bs-keyboard="true">
    <div class="modal-dialog <?= $is_floating ? '' : 'modal-dialog-centered'; ?>">
        <div class="modal-content" id="popupModalContent">
            
            <!-- Barra de Progresso de Auto-Fechamento Neon (Quando Ativada) -->
            <?php if ($p_autoclose == 1 && $p_autoclose_bar == 1): ?>
                <div class="popup-autoclose-progress-wrap" title="Fechamento automático">
                    <div class="popup-autoclose-progress-bar" id="popupProgressBar"></div>
                </div>
            <?php endif; ?>

            <!-- Botão de Fechar Rápido (X) Estilo Glassmorphism -->
            <button type="button" class="popup-close-circle" data-bs-dismiss="modal" aria-label="Fechar" title="Fechar aviso">
                <i class="fas fa-times"></i>
            </button>

            <!-- Container Split de 2 Colunas Moderno -->
            <div class="popup-split-wrapper <?= !$has_image ? 'no-image' : ''; ?>">
                
                <!-- Coluna 1: Imagem Destaque (45% de largura, altura total) -->
                <?php if ($has_image): ?>
                    <div class="popup-split-col-media">
                        <?php if (!empty($p_btn_url)): ?>
                            <a href="<?= htmlspecialchars($p_btn_url, ENT_QUOTES, 'UTF-8'); ?>" target="<?= htmlspecialchars($p_btn_target); ?>" <?= $btn_rel; ?> class="d-block h-100 popup-cta-trigger" title="<?= htmlspecialchars($p_title ?: 'Saiba Mais'); ?>">
                                <img src="<?= htmlspecialchars($p_image, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($p_title ?: 'Aviso Pronto Saúde', ENT_QUOTES, 'UTF-8'); ?>" class="popup-split-img">
                            </a>
                        <?php else: ?>
                            <img src="<?= htmlspecialchars($p_image, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($p_title ?: 'Aviso Pronto Saúde', ENT_QUOTES, 'UTF-8'); ?>" class="popup-split-img">
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Coluna 2: Conteúdo Textual, Diferenciais e Botões Lado a Lado (55%) -->
                <div class="popup-split-col-body">
                    <?php if (!empty($p_badge)): ?>
                        <div class="mb-2">
                            <span class="popup-badge">
                                <i class="<?= htmlspecialchars($p_badge_icon); ?>"></i>
                                <?= htmlspecialchars($p_badge, ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($p_title)): ?>
                        <h3 class="popup-title" id="modalPopupPromocionalLabel">
                            <?= htmlspecialchars($p_title, ENT_QUOTES, 'UTF-8'); ?>
                        </h3>
                    <?php endif; ?>

                    <?php if (!empty($p_text)): ?>
                        <div class="popup-desc">
                            <?= (strpos($p_text, '<') !== false && strpos($p_text, '>') !== false) ? $p_text : nl2br(htmlspecialchars($p_text, ENT_QUOTES, 'UTF-8')); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Chips Rápidos de Diferenciais Clínicos -->
                    <div class="popup-feature-pills">
                        <span class="popup-feature-pill">
                            <i class="fas fa-user-md"></i> Especialistas
                        </span>
                        <span class="popup-feature-pill">
                            <i class="fas fa-bolt"></i> Agendamento Ágil
                        </span>
                        <span class="popup-feature-pill">
                            <i class="fas fa-id-card"></i> Cartão Fidelidade
                        </span>
                    </div>

                    <!-- Botões de Ação UM AO LADO DO OUTRO (Horizontal Flex) -->
                    <div class="popup-actions-row">
                        <?php if (!empty($p_btn_url)): ?>
                            <a href="<?= htmlspecialchars($p_btn_url, ENT_QUOTES, 'UTF-8'); ?>" target="<?= htmlspecialchars($p_btn_target); ?>" <?= $btn_rel; ?> class="btn-popup-cta popup-cta-trigger">
                                <span><?= htmlspecialchars($p_btn_txt, ENT_QUOTES, 'UTF-8'); ?></span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        <?php endif; ?>

                        <?php if ($p_show_sec_btn == 1 && !empty($p_btn_sec_txt)): ?>
                            <button type="button" class="btn-popup-dismiss-btn" data-bs-dismiss="modal">
                                <?= htmlspecialchars($p_btn_sec_txt, ENT_QUOTES, 'UTF-8'); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

<!-- Motor JavaScript Completo de Gatilhos, Auto-Close e Persistência -->
<script>
(function() {
    var POPUP_CONFIG = {
        devices:       <?= json_encode($p_devices); ?>,
        trigger:       <?= json_encode($p_trigger); ?>,
        scrollDepth:   <?= (int)$p_scroll_depth; ?>,
        delayMs:       <?= (int)$p_delay; ?>,
        autoClose:     <?= (int)$p_autoclose; ?>,
        autoCloseSec:  <?= (int)$p_autoclose_sec; ?>,
        position:      <?= json_encode($p_position); ?>,
        reopenMode:    <?= json_encode($p_reopen_mode); ?>,
        expireVal:     <?= (int)$p_expire_val; ?>,
        storageKey:    'pronto_saude_popup_lock',
        isAdmin:       <?= (!empty($_SESSION['user']) || isset($_GET['preview_popup'])) ? 'true' : 'false'; ?>
    };

    function shouldDisplayPopup() {
        // 1. Administrador ou Pré-visualização: sempre exibe para testes sem bloqueio de 24h
        if (POPUP_CONFIG.isAdmin || window.location.search.indexOf('preview_popup') !== -1) {
            return true;
        }

        // 2. Verificação de Dispositivo
        var width = window.innerWidth || document.documentElement.clientWidth;
        if (POPUP_CONFIG.devices === 'desktop' && width < 992) return false;
        if (POPUP_CONFIG.devices === 'mobile' && width >= 992) return false;

        // 3. Verificação de Bloqueio / Reabertura
        var lockData = localStorage.getItem(POPUP_CONFIG.storageKey);
        if (lockData) {
            if (lockData === 'never') {
                return false;
            }
            var expireTime = parseInt(lockData, 10);
            var now = new Date().getTime();
            if (!isNaN(expireTime) && now < expireTime) {
                return false;
            }
        }
        return true;
    }

    function recordDismissal() {
        var mode = POPUP_CONFIG.reopenMode;
        var now = new Date().getTime();

        if (mode === 'never') {
            try { localStorage.setItem(POPUP_CONFIG.storageKey, 'never'); } catch(e){}
        } else if (mode === 'always') {
            try { localStorage.removeItem(POPUP_CONFIG.storageKey); } catch(e){}
        } else if (mode === 'days') {
            var expDays = now + (POPUP_CONFIG.expireVal * 24 * 60 * 60 * 1000);
            try { localStorage.setItem(POPUP_CONFIG.storageKey, expDays.toString()); } catch(e){}
        } else {
            // Padrão: Horas
            var expHours = now + (POPUP_CONFIG.expireVal * 60 * 60 * 1000);
            try { localStorage.setItem(POPUP_CONFIG.storageKey, expHours.toString()); } catch(e){}
        }
    }

    function initPopupPromocionalEngine() {
        if (!shouldDisplayPopup()) return;

        var modalEl = document.getElementById('modalPopupPromocional');
        if (!modalEl || typeof bootstrap === 'undefined') return;

        var isShown = false;
        var bsModal = null;
        var autoCloseTimer = null;
        var autoCloseProgressInterval = null;
        var remainingMs = POPUP_CONFIG.autoCloseSec * 1000;
        var totalMs = remainingMs;
        var isHovered = false;

        function showModalNow() {
            if (isShown) return;
            isShown = true;

            try {
                var isFloating = (POPUP_CONFIG.position === 'bottom-right' || POPUP_CONFIG.position === 'bottom-left');
                bsModal = new bootstrap.Modal(modalEl, {
                    backdrop: isFloating ? false : undefined,
                    keyboard: true
                });
                bsModal.show();

                // Tratamento especial para modal flutuante: remove backdrop escuro caso seja criado
                if (isFloating) {
                    setTimeout(function() {
                        var backdrops = document.querySelectorAll('.modal-backdrop');
                        backdrops.forEach(function(b) {
                            b.classList.add('ps-floating-backdrop');
                        });
                    }, 50);
                }

                // Inicia contagem regressiva de auto-fechamento se ativado
                if (POPUP_CONFIG.autoClose === 1) {
                    startAutoCloseCount();
                }

                // Listeners de fechamento e clique
                modalEl.addEventListener('hidden.bs.modal', function () {
                    recordDismissal();
                    clearAutoClose();
                }, { once: true });

                var ctaButtons = modalEl.querySelectorAll('.popup-cta-trigger');
                ctaButtons.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        recordDismissal();
                    });
                });

            } catch (err) {
                console.warn('Erro ao inicializar modal:', err);
            }
        }

        // Funções de Auto-Fechamento com Pausa no Hover
        function startAutoCloseCount() {
            var progressBar = document.getElementById('popupProgressBar');
            var step = 100;

            autoCloseProgressInterval = setInterval(function() {
                if (isHovered) return; // Pausa se o usuário estiver com o mouse sobre o popup

                remainingMs -= step;
                if (progressBar) {
                    var pct = Math.max(0, (remainingMs / totalMs) * 100);
                    progressBar.style.width = pct + '%';
                }

                if (remainingMs <= 0) {
                    clearAutoClose();
                    if (bsModal) {
                        bsModal.hide();
                    }
                }
            }, step);

            // Pausa no hover
            var content = document.getElementById('popupModalContent');
            if (content) {
                content.addEventListener('mouseenter', function() { isHovered = true; });
                content.addEventListener('mouseleave', function() { isHovered = false; });
            }
        }

        function clearAutoClose() {
            if (autoCloseProgressInterval) {
                clearInterval(autoCloseProgressInterval);
                autoCloseProgressInterval = null;
            }
        }

        // Configuração dos Gatilhos (Trigger)
        if (POPUP_CONFIG.trigger === 'scroll') {
            function checkScrollTrigger() {
                if (isShown) return;
                var scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                var docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
                if (docHeight <= 0) return;
                var scrollPct = (scrollTop / docHeight) * 100;

                if (scrollPct >= POPUP_CONFIG.scrollDepth) {
                    window.removeEventListener('scroll', checkScrollTrigger);
                    showModalNow();
                }
            }
            window.addEventListener('scroll', checkScrollTrigger, { passive: true });
            setTimeout(checkScrollTrigger, 1000);
        } else if (POPUP_CONFIG.trigger === 'exit_intent') {
            function checkExitIntent(e) {
                if (isShown) return;
                if (e.clientY <= 12) {
                    document.removeEventListener('mouseleave', checkExitIntent);
                    showModalNow();
                }
            }
            if (window.innerWidth >= 992) {
                document.addEventListener('mouseleave', checkExitIntent);
            } else {
                setTimeout(showModalNow, Math.max(2000, POPUP_CONFIG.delayMs));
            }
        } else {
            // Padrão: Tempo (Delay)
            setTimeout(showModalNow, POPUP_CONFIG.delayMs);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPopupPromocionalEngine);
    } else {
        initPopupPromocionalEngine();
    }
})();
</script>
