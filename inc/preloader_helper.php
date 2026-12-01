<?php
/**
 * Pronto Saúde - Sistema Unificado e Personalizável de Preloader (Site Público & Painel Admin)
 * Contém:
 * - Auto-migração idempotente das colunas em tbl_settings
 * - Catálogo com 8 formas e animações médicas/modernas em SVG + CSS puro
 * - Renderização unificada para Site Público, Painel Admin e Live Preview
 */

if (!function_exists('pronto_ensure_preloader_columns')) {
    function pronto_ensure_preloader_columns(PDO $pdo) {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        $columns = [
            'preloader_admin'        => "TINYINT(1) NOT NULL DEFAULT 0",
            'preloader_style'        => "VARCHAR(40) NOT NULL DEFAULT 'hospital_pulse'",
            'preloader_theme'        => "VARCHAR(20) NOT NULL DEFAULT 'auto'",
            'preloader_accent_color' => "VARCHAR(20) NOT NULL DEFAULT '#0a6b74'",
            'preloader_title'        => "VARCHAR(100) NOT NULL DEFAULT 'Pronto Saúde'",
            'preloader_subtitle'     => "VARCHAR(180) NOT NULL DEFAULT 'Cuidando de você com excelência...'",
            'preloader_show_text'    => "TINYINT(1) NOT NULL DEFAULT 1",
            'preloader_speed'        => "VARCHAR(20) NOT NULL DEFAULT 'normal'",
            'preloader_timeout_ms'   => "INT(11) NOT NULL DEFAULT 350",
        ];

        $existing = [];
        try {
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'sqlite') {
                $st = $pdo->query("PRAGMA table_info(tbl_settings)");
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $existing[$r['name']] = true;
                }
            } else {
                $st = $pdo->query("SHOW COLUMNS FROM tbl_settings");
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $existing[$r['Field']] = true;
                }
            }

            foreach ($columns as $col => $def) {
                if (!isset($existing[$col])) {
                    $pdo->exec("ALTER TABLE tbl_settings ADD COLUMN {$col} {$def}");
                }
            }
        } catch (Exception $e) {}
    }
}

if (!function_exists('pronto_get_preloader_catalog')) {
    function pronto_get_preloader_catalog() {
        return [
            'hospital_pulse' => [
                'label' => 'Pulso Hospitalar',
                'desc'  => 'Anel giratório + batimento cardíaco central',
            ],
            'ecg_heartbeat' => [
                'label' => 'Monitor ECG',
                'desc'  => 'Traçado clínico contínuo de eletrocardiograma',
            ],
            'medical_cross_spin' => [
                'label' => 'Cruz Orbital',
                'desc'  => 'Cruz médica centralizada com órbitas rotativas',
            ],
            'dna_helix' => [
                'label' => 'Ondas / DNA Clínico',
                'desc'  => 'Esferas alternadas em movimento fluido',
            ],
            'dots_wave' => [
                'label' => 'Esferas em Onda',
                'desc'  => '4 pontos modernos em ondulação rítmica',
            ],
            'double_ring' => [
                'label' => 'Anéis Concêntricos',
                'desc'  => 'Dois arcos girando em sentidos opostos',
            ],
            'square_morph' => [
                'label' => 'Cubo Dinâmico',
                'desc'  => 'Forma geométrica com rotação e escala suave',
            ],
            'progress_bar' => [
                'label' => 'Escudo & Barra',
                'desc'  => 'Emblema institucional com barra deslizante',
            ],
        ];
    }
}

if (!function_exists('pronto_get_preloader_themes')) {
    function pronto_get_preloader_themes() {
        return [
            'auto'  => 'Automático (Segue o Tema Claro/Escuro)',
            'light' => 'Claro Cristal (Fundo Branco Limpo)',
            'dark'  => 'Escuro Hospitalar (Azul Profundo)',
            'teal'  => 'Teal Institucional (Gradiente Oficial)',
        ];
    }
}

if (!function_exists('pronto_normalize_preloader_config')) {
    function pronto_normalize_preloader_config(array $row) {
        $catalog = pronto_get_preloader_catalog();
        $style = trim((string)($row['preloader_style'] ?? 'hospital_pulse'));
        if (!isset($catalog[$style])) {
            $style = 'hospital_pulse';
        }

        $theme = trim((string)($row['preloader_theme'] ?? 'auto'));
        if (!in_array($theme, ['auto', 'light', 'dark', 'teal'], true)) {
            $theme = 'auto';
        }

        $accent = trim((string)($row['preloader_accent_color'] ?? '#0a6b74'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            $accent = '#0a6b74';
        }

        $speed = trim((string)($row['preloader_speed'] ?? 'normal'));
        if (!in_array($speed, ['fast', 'normal', 'slow'], true)) {
            $speed = 'normal';
        }

        $timeout = (int)($row['preloader_timeout_ms'] ?? 350);
        if ($timeout < 0 || $timeout > 2500) {
            $timeout = 350;
        }

        $title = trim((string)($row['preloader_title'] ?? ''));
        if ($title === '') $title = 'Pronto Saúde';

        $subtitle = trim((string)($row['preloader_subtitle'] ?? ''));

        return [
            'preloader'              => (int)($row['preloader'] ?? 1),
            'preloader_admin'        => (int)($row['preloader_admin'] ?? 0),
            'preloader_style'        => $style,
            'preloader_theme'        => $theme,
            'preloader_accent_color' => $accent,
            'preloader_title'        => $title,
            'preloader_subtitle'     => $subtitle !== '' ? $subtitle : 'Cuidando de você com excelência...',
            'preloader_show_text'    => isset($row['preloader_show_text']) ? (int)$row['preloader_show_text'] : 1,
            'preloader_speed'        => $speed,
            'preloader_timeout_ms'   => $timeout,
        ];
    }
}

if (!function_exists('pronto_render_preloader_shape')) {
    /**
     * Renderiza o elemento gráfico SVG/CSS da forma escolhida (reutilizado no Site, Admin e Live Preview).
     */
    function pronto_render_preloader_shape(string $style) {
        switch ($style) {
            case 'ecg_heartbeat':
                return '<div class="ps-pl-shape ps-pl-ecg" aria-hidden="true">'
                    . '<svg viewBox="0 0 120 48" class="ps-pl-ecg-svg" fill="none">'
                    . '<path class="ps-pl-ecg-track" d="M2 26 H28 L36 18 L43 34 L53 6 L64 42 L72 20 L80 26 H118" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
                    . '<path class="ps-pl-ecg-line" d="M2 26 H28 L36 18 L43 34 L53 6 L64 42 L72 20 L80 26 H118" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>'
                    . '</svg>'
                    . '</div>';

            case 'medical_cross_spin':
                return '<div class="ps-pl-shape ps-pl-cross-wrap" aria-hidden="true">'
                    . '<span class="ps-pl-cross-orbit"></span>'
                    . '<span class="ps-pl-cross-core">'
                    . '<svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor"><path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6V3z"/></svg>'
                    . '</span>'
                    . '</div>';

            case 'dna_helix':
                return '<div class="ps-pl-shape ps-pl-dna" aria-hidden="true">'
                    . '<span></span><span></span><span></span><span></span><span></span><span></span>'
                    . '</div>';

            case 'dots_wave':
                return '<div class="ps-pl-shape ps-pl-dots" aria-hidden="true">'
                    . '<span></span><span></span><span></span><span></span>'
                    . '</div>';

            case 'double_ring':
                return '<div class="ps-pl-shape ps-pl-double-ring" aria-hidden="true">'
                    . '<span class="ps-pl-ring-outer"></span>'
                    . '<span class="ps-pl-ring-inner"></span>'
                    . '</div>';

            case 'square_morph':
                return '<div class="ps-pl-shape ps-pl-square-morph" aria-hidden="true">'
                    . '<span class="ps-pl-sq-frame"></span>'
                    . '<span class="ps-pl-sq-dot"></span>'
                    . '</div>';

            case 'progress_bar':
                return '<div class="ps-pl-shape ps-pl-bar-wrap" aria-hidden="true">'
                    . '<div class="ps-pl-bar-icon">'
                    . '<svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm3 11h-2v2h-2v-2H9v-2h2V9h2v2h2v2z"/></svg>'
                    . '</div>'
                    . '<div class="ps-pl-bar-track"><span class="ps-pl-bar-fill"></span></div>'
                    . '</div>';

            case 'hospital_pulse':
            default:
                return '<div class="ps-pl-shape ps-pl-hospital" aria-hidden="true">'
                    . '<div class="ps-pl-ring"></div>'
                    . '<div class="ps-pl-center">'
                    . '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" class="ps-pl-heart-svg"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>'
                    . '</div>'
                    . '</div>';
        }
    }
}

if (!function_exists('pronto_get_preloader_styles')) {
    /**
     * CSS compartilhado agnóstico para todos os preloaders (Site Público, Painel Admin e Live Preview).
     */
    function pronto_get_preloader_styles() {
        static $emitted = false;
        if ($emitted) return '';
        $emitted = true;

        return <<<CSS
<style id="psPreloaderUnifiedStyles">
.ps-preloader-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999999;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 1;
    visibility: visible;
    transition: opacity 0.38s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.38s ease;
    --ps-pl-accent: #0a6b74;
    --ps-pl-sec: #10b981;
    --ps-pl-bg: #ffffff;
    --ps-pl-title-col: #0f172a;
    --ps-pl-sub-col: #64748b;
    --ps-pl-dur: 1s;
    background: var(--ps-pl-bg);
}
.ps-preloader-overlay.ps-pl-hidden {
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
}
.ps-preloader-overlay[data-pl-theme="light"],
.ps-pl-preview-box[data-pl-theme="light"] {
    --ps-pl-bg: #ffffff;
    --ps-pl-title-col: #0f172a;
    --ps-pl-sub-col: #64748b;
}
.ps-preloader-overlay[data-pl-theme="dark"],
.ps-pl-preview-box[data-pl-theme="dark"] {
    --ps-pl-bg: #0b1320;
    --ps-pl-title-col: #f8fafc;
    --ps-pl-sub-col: #94a3b8;
}
.ps-preloader-overlay[data-pl-theme="teal"],
.ps-pl-preview-box[data-pl-theme="teal"] {
    --ps-pl-bg: linear-gradient(135deg, #071822 0%, #07474d 55%, #0a6b74 100%);
    --ps-pl-title-col: #ffffff;
    --ps-pl-sub-col: rgba(255, 255, 255, 0.8);
}
.ps-preloader-overlay[data-pl-theme="auto"],
.ps-pl-preview-box[data-pl-theme="auto"] {
    --ps-pl-bg: #ffffff;
    --ps-pl-title-col: #0f172a;
    --ps-pl-sub-col: #64748b;
}
[data-bs-theme="dark"] .ps-preloader-overlay[data-pl-theme="auto"],
[data-bs-theme="dark"] .ps-pl-preview-box[data-pl-theme="auto"] {
    --ps-pl-bg: #0b1320;
    --ps-pl-title-col: #f8fafc;
    --ps-pl-sub-col: #94a3b8;
}
.ps-preloader-overlay[data-pl-speed="fast"],
.ps-pl-preview-box[data-pl-speed="fast"] { --ps-pl-dur: 0.65s; }
.ps-preloader-overlay[data-pl-speed="normal"],
.ps-pl-preview-box[data-pl-speed="normal"] { --ps-pl-dur: 1s; }
.ps-preloader-overlay[data-pl-speed="slow"],
.ps-pl-preview-box[data-pl-speed="slow"] { --ps-pl-dur: 1.5s; }

.ps-pl-inner {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 16px;
    text-align: center;
    padding: 20px;
}
.ps-pl-brand {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
}
.ps-pl-title {
    font-family: Outfit, 'Plus Jakarta Sans', system-ui, sans-serif;
    font-size: 1.25rem;
    font-weight: 800;
    letter-spacing: -0.3px;
    color: var(--ps-pl-title-col);
}
.ps-pl-sub {
    font-size: 0.86rem;
    font-weight: 500;
    color: var(--ps-pl-sub-col);
}

/* 1. Pulso Hospitalar */
.ps-pl-hospital {
    position: relative;
    width: 82px;
    height: 82px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.ps-pl-hospital .ps-pl-ring {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    border: 3.5px solid rgba(128, 128, 128, 0.18);
    border-top-color: var(--ps-pl-accent);
    border-right-color: var(--ps-pl-sec);
    animation: psPlSpin calc(var(--ps-pl-dur) * 0.9) linear infinite;
}
.ps-pl-hospital .ps-pl-center {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: var(--ps-pl-accent);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
}
.ps-pl-heart-svg {
    animation: psPlPulse calc(var(--ps-pl-dur) * 1.25) ease-in-out infinite;
}

/* 2. Monitor ECG */
.ps-pl-ecg {
    width: 120px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.ps-pl-ecg-svg {
    width: 100%;
    height: 100%;
}
.ps-pl-ecg-track {
    stroke: rgba(128, 128, 128, 0.2);
}
.ps-pl-ecg-line {
    stroke: var(--ps-pl-accent);
    stroke-dasharray: 180;
    stroke-dashoffset: 180;
    animation: psPlEcg calc(var(--ps-pl-dur) * 1.6) ease-in-out infinite;
}
@keyframes psPlEcg {
    0% { stroke-dashoffset: 180; opacity: 0.4; }
    50% { stroke-dashoffset: 0; opacity: 1; }
    100% { stroke-dashoffset: -180; opacity: 0.4; }
}

/* 3. Cruz Orbital */
.ps-pl-cross-wrap {
    position: relative;
    width: 78px;
    height: 78px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.ps-pl-cross-orbit {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    border: 3px dashed var(--ps-pl-accent);
    opacity: 0.65;
    animation: psPlSpin calc(var(--ps-pl-dur) * 2.4) linear infinite;
}
.ps-pl-cross-core {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    background: var(--ps-pl-accent);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: psPlPulse calc(var(--ps-pl-dur) * 1.4) ease-in-out infinite;
}

/* 4. Ondas / DNA Clínico */
.ps-pl-dna {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 52px;
}
.ps-pl-dna span {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--ps-pl-accent);
    animation: psPlDna calc(var(--ps-pl-dur) * 1.1) ease-in-out infinite;
}
.ps-pl-dna span:nth-child(even) { background: var(--ps-pl-sec); }
.ps-pl-dna span:nth-child(2) { animation-delay: 0.12s; }
.ps-pl-dna span:nth-child(3) { animation-delay: 0.24s; }
.ps-pl-dna span:nth-child(4) { animation-delay: 0.36s; }
.ps-pl-dna span:nth-child(5) { animation-delay: 0.48s; }
.ps-pl-dna span:nth-child(6) { animation-delay: 0.6s; }
@keyframes psPlDna {
    0%, 100% { transform: translateY(-12px) scale(0.85); opacity: 0.55; }
    50% { transform: translateY(12px) scale(1.25); opacity: 1; }
}

/* 5. Esferas em Onda */
.ps-pl-dots {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    height: 48px;
}
.ps-pl-dots span {
    width: 13px;
    height: 13px;
    border-radius: 50%;
    background: var(--ps-pl-accent);
    animation: psPlBounce calc(var(--ps-pl-dur) * 1.1) infinite ease-in-out both;
}
.ps-pl-dots span:nth-child(1) { animation-delay: -0.32s; }
.ps-pl-dots span:nth-child(2) { animation-delay: -0.16s; background: var(--ps-pl-sec); }
.ps-pl-dots span:nth-child(3) { animation-delay: 0s; }
.ps-pl-dots span:nth-child(4) { animation-delay: 0.16s; background: var(--ps-pl-sec); }
@keyframes psPlBounce {
    0%, 80%, 100% { transform: scale(0.45); opacity: 0.45; }
    40% { transform: scale(1.1); opacity: 1; }
}

/* 6. Anéis Concêntricos */
.ps-pl-double-ring {
    position: relative;
    width: 74px;
    height: 74px;
}
.ps-pl-double-ring span {
    position: absolute;
    border-radius: 50%;
    border: 3.5px solid transparent;
}
.ps-pl-ring-outer {
    inset: 0;
    border-top-color: var(--ps-pl-accent) !important;
    border-bottom-color: var(--ps-pl-accent) !important;
    animation: psPlSpin calc(var(--ps-pl-dur) * 1.1) linear infinite;
}
.ps-pl-ring-inner {
    inset: 12px;
    border-left-color: var(--ps-pl-sec) !important;
    border-right-color: var(--ps-pl-sec) !important;
    animation: psPlSpinRev calc(var(--ps-pl-dur) * 0.85) linear infinite;
}

/* 7. Cubo Dinâmico */
.ps-pl-square-morph {
    position: relative;
    width: 64px;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.ps-pl-sq-frame {
    position: absolute;
    inset: 4px;
    border: 3.5px solid var(--ps-pl-accent);
    border-radius: 14px;
    animation: psPlSquareMorph calc(var(--ps-pl-dur) * 1.5) ease-in-out infinite;
}
.ps-pl-sq-dot {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: var(--ps-pl-sec);
    animation: psPlPulse calc(var(--ps-pl-dur) * 1.1) ease-in-out infinite;
}
@keyframes psPlSquareMorph {
    0% { transform: rotate(0deg) scale(1); border-radius: 14px; }
    50% { transform: rotate(180deg) scale(0.8); border-radius: 50%; }
    100% { transform: rotate(360deg) scale(1); border-radius: 14px; }
}

/* 8. Escudo & Barra Progressiva */
.ps-pl-bar-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    width: 140px;
}
.ps-pl-bar-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: var(--ps-pl-accent);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: psPlPulse calc(var(--ps-pl-dur) * 1.3) ease-in-out infinite;
}
.ps-pl-bar-track {
    width: 100%;
    height: 6px;
    border-radius: 999px;
    background: rgba(128, 128, 128, 0.22);
    overflow: hidden;
    position: relative;
}
.ps-pl-bar-fill {
    position: absolute;
    inset: 0;
    width: 45%;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--ps-pl-accent), var(--ps-pl-sec));
    animation: psPlBarSlide calc(var(--ps-pl-dur) * 1.2) ease-in-out infinite;
}
@keyframes psPlBarSlide {
    0% { transform: translateX(-110%); }
    100% { transform: translateX(240%); }
}

@keyframes psPlSpin { to { transform: rotate(360deg); } }
@keyframes psPlSpinRev { to { transform: rotate(-360deg); } }
@keyframes psPlPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.16); }
}
</style>
CSS;
    }
}

if (!function_exists('pronto_render_preloader')) {
    /**
     * Emite CSS, markup e script de auto-fechamento suave do preloader ativo.
     */
    function pronto_render_preloader(array $row, string $context = 'site') {
        $cfg = pronto_normalize_preloader_config($row);
        $isEnabled = ($context === 'admin') ? ($cfg['preloader_admin'] === 1) : ($cfg['preloader'] === 1);
        if (!$isEnabled) {
            return '';
        }

        $themeAttr = $cfg['preloader_theme'];
        $accentHex = $cfg['preloader_accent_color'];
        $speedAttr = $cfg['preloader_speed'];
        $delayMs   = $cfg['preloader_timeout_ms'];
        $shapeHtml = pronto_render_preloader_shape($cfg['preloader_style']);

        $showText  = ($cfg['preloader_show_text'] === 1);
        $titleHtml = htmlspecialchars($cfg['preloader_title'], ENT_QUOTES, 'UTF-8');
        $subHtml   = htmlspecialchars($cfg['preloader_subtitle'], ENT_QUOTES, 'UTF-8');

        ob_start();
        echo pronto_get_preloader_styles();
        ?>
        <div id="preloader"
             class="ps-preloader-overlay"
             data-pl-theme="<?= htmlspecialchars($themeAttr, ENT_QUOTES, 'UTF-8'); ?>"
             data-pl-speed="<?= htmlspecialchars($speedAttr, ENT_QUOTES, 'UTF-8'); ?>"
             style="--ps-pl-accent: <?= htmlspecialchars($accentHex, ENT_QUOTES, 'UTF-8'); ?>;"
             aria-hidden="true">
            <div id="status" class="ps-pl-inner">
                <?= $shapeHtml; ?>
                <?php if ($showText): ?>
                <div class="ps-pl-brand">
                    <span class="ps-pl-title"><?= $titleHtml; ?></span>
                    <?php if ($subHtml !== ''): ?>
                        <span class="ps-pl-sub"><?= $subHtml; ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <script>
        (function () {
            var el = document.getElementById('preloader');
            if (!el) return;
            var delay = <?= (int)$delayMs; ?>;
            var hideFn = function () {
                if (el.classList.contains('ps-pl-hidden')) return;
                el.classList.add('ps-pl-hidden');
                setTimeout(function () {
                    if (el && el.parentNode) el.parentNode.removeChild(el);
                }, 420);
            };
            if (document.readyState === 'complete') {
                setTimeout(hideFn, delay);
            } else {
                window.addEventListener('load', function () { setTimeout(hideFn, delay); });
            }
            setTimeout(hideFn, Math.max(2200, delay + 1800));
        })();
        </script>
        <?php
        return trim(ob_get_clean());
    }
}
