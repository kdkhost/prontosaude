<?php
/**
 * Helper de Banners Publicitários do Portal Público (Pronto Saúde)
 * Carrega e renderiza com segurança os anúncios cadastrados no painel administrativo:
 * - tbl_advertisement_home (adv_id 1: Topo/Destaque Home, adv_id 2: Abaixo das Notícias)
 * - tbl_advertisement_sidebar (Sidebar Top / Sidebar Bottom)
 * - tbl_advertisement_category (Categorias / Pós-Especialidades)
 */

if (!function_exists('pronto_resolve_adv_url')) {
    function pronto_resolve_adv_url($raw_url) {
        $url = trim((string)$raw_url);
        if ($url === '' || $url === '#') {
            return '';
        }
        if (preg_match('/^(https?:\/\/|mailto:|tel:)/i', $url)) {
            return $url;
        }
        if (strpos($url, '../') === 0) {
            return BASE_URL . ltrim(substr($url, 3), '/');
        }
        return BASE_URL . ltrim($url, '/');
    }
}

if (!function_exists('pronto_is_adv_visible')) {
    function pronto_is_adv_visible($row) {
        if (empty($row) || !is_array($row)) {
            return false;
        }
        $status = trim((string)($row['adv_status'] ?? 'Show'));
        if (strcasecmp($status, 'Hide') === 0 || strcasecmp($status, 'Inactive') === 0 || $status === '0') {
            return false;
        }
        $photo = trim((string)($row['adv_photo'] ?? ''));
        if ($photo === '') {
            return false;
        }
        return file_exists(__DIR__ . '/../assets/uploads/' . $photo);
    }
}

if (!function_exists('pronto_render_ad_inner')) {
    /**
     * Monta o conteúdo clicável/imagem interno de um único banner sem o container externo.
     */
    function pronto_render_ad_inner(array $ad, array $options = [], bool $eager = false) {
        $photo = trim((string)$ad['adv_photo']);
        $filePath = __DIR__ . '/../assets/uploads/' . $photo;
        $ver = @filemtime($filePath) ?: time();
        $imgSrc = BASE_URL . 'assets/uploads/' . rawurlencode($photo) . '?v=' . $ver;

        $alt = trim((string)($ad['adv_title'] ?? ''));
        if ($alt === '') {
            $alt = $options['default_alt'] ?? 'Campanha Institucional Pronto Saúde';
        }

        $resolvedUrl = pronto_resolve_adv_url($ad['adv_url'] ?? '');
        $isExternal = ($resolvedUrl !== '' && preg_match('/^https?:\/\//i', $resolvedUrl) && strpos($resolvedUrl, BASE_URL) !== 0);
        $loadingAttr = $eager ? 'eager' : 'lazy';

        $imgTag = '<img src="' . htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '" class="ps-ad-banner-img img-fluid" loading="' . $loadingAttr . '" decoding="async">';

        if ($resolvedUrl !== '') {
            return '<a href="' . htmlspecialchars($resolvedUrl, ENT_QUOTES, 'UTF-8') . '" class="ps-ad-banner-link"'
                . ($isExternal ? ' target="_blank" rel="noopener noreferrer"' : '')
                . ' aria-label="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '">'
                . $imgTag
                . '</a>';
        }

        return '<div class="ps-ad-banner-link">' . $imgTag . '</div>';
    }
}

if (!function_exists('pronto_render_ad_banner')) {
    function pronto_render_ad_banner($ad, $options = []) {
        if (!pronto_is_adv_visible($ad)) {
            return '';
        }

        $maxWidth  = $options['max_width'] ?? '100%';
        $wrapClass = $options['wrap_class'] ?? 'ps-ad-banner-box';
        $badgeText = $options['badge'] ?? 'Publicidade';

        ob_start();
        ?>
        <div class="<?= htmlspecialchars($wrapClass, ENT_QUOTES, 'UTF-8'); ?>" style="max-width: <?= htmlspecialchars($maxWidth, ENT_QUOTES, 'UTF-8'); ?>;">
            <?php if ($badgeText !== ''): ?>
                <span class="ps-ad-badge"><i class="fas fa-bullhorn me-1"></i><?= htmlspecialchars($badgeText, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
            <?= pronto_render_ad_inner($ad, $options, false); ?>
        </div>
        <?php
        return trim(ob_get_clean());
    }
}

if (!function_exists('pronto_render_ad_rotator')) {
    /**
     * Renderiza uma coleção de banners em UM único local/espaço com ordem aleatória
     * e alternância automática suave entre os anúncios ativos.
     */
    function pronto_render_ad_rotator(array $ads, array $options = []) {
        $visible = array_values(array_filter($ads, 'pronto_is_adv_visible'));
        if (empty($visible)) {
            return '';
        }

        if (count($visible) === 1) {
            return pronto_render_ad_banner($visible[0], $options);
        }

        // Sorteia a ordem a cada requisição para exposição aleatória justa
        shuffle($visible);

        $maxWidth  = $options['max_width'] ?? '100%';
        $wrapClass = ($options['wrap_class'] ?? 'ps-ad-banner-box') . ' ps-ad-rotator';
        $badgeText = $options['badge'] ?? 'Publicidade';
        $interval  = (int)($options['interval'] ?? 4500);
        if ($interval < 2000) {
            $interval = 4500;
        }

        static $scriptEmitted = false;

        ob_start();
        ?>
        <div class="<?= htmlspecialchars($wrapClass, ENT_QUOTES, 'UTF-8'); ?>"
             style="max-width: <?= htmlspecialchars($maxWidth, ENT_QUOTES, 'UTF-8'); ?>;"
             data-interval="<?= $interval; ?>">
            <?php if ($badgeText !== ''): ?>
                <span class="ps-ad-badge"><i class="fas fa-bullhorn me-1"></i><?= htmlspecialchars($badgeText, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
            <div class="ps-ad-rotator-track">
                <?php foreach ($visible as $idx => $ad): ?>
                    <div class="ps-ad-rotator-slide <?= $idx === 0 ? 'is-active' : ''; ?>"
                         aria-hidden="<?= $idx === 0 ? 'false' : 'true'; ?>">
                        <?= pronto_render_ad_inner($ad, $options, true); ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="ps-ad-dots" role="tablist" aria-label="Alternar banners publicitários">
                <?php foreach ($visible as $idx => $ad): ?>
                    <button type="button"
                            class="ps-ad-dot <?= $idx === 0 ? 'is-active' : ''; ?>"
                            data-slide-idx="<?= $idx; ?>"
                            aria-label="Exibir banner <?= $idx + 1; ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        if (!$scriptEmitted) {
            $scriptEmitted = true;
            ?>
            <script>
            (function () {
                if (window.__psAdRotatorBound) return;
                window.__psAdRotatorBound = true;

                function startRotators() {
                    document.querySelectorAll('.ps-ad-rotator').forEach(function (box) {
                        if (box.dataset.rotatorInit === '1') return;
                        box.dataset.rotatorInit = '1';

                        var slides = box.querySelectorAll('.ps-ad-rotator-slide');
                        var dots   = box.querySelectorAll('.ps-ad-dot');
                        if (slides.length < 2) return;

                        var current  = 0;
                        var delay    = parseInt(box.getAttribute('data-interval') || '4500', 10);
                        var timer    = null;
                        var paused   = false;

                        function showSlide(nextIdx) {
                            slides[current].classList.remove('is-active');
                            slides[current].setAttribute('aria-hidden', 'true');
                            if (dots[current]) dots[current].classList.remove('is-active');

                            current = (nextIdx + slides.length) % slides.length;

                            slides[current].classList.add('is-active');
                            slides[current].setAttribute('aria-hidden', 'false');
                            if (dots[current]) dots[current].classList.add('is-active');
                        }

                        function schedule() {
                            if (timer) clearInterval(timer);
                            timer = setInterval(function () {
                                if (!paused && !document.hidden) {
                                    showSlide(current + 1);
                                }
                            }, delay);
                        }

                        dots.forEach(function (btn) {
                            btn.addEventListener('click', function (ev) {
                                ev.preventDefault();
                                ev.stopPropagation();
                                var idx = parseInt(btn.getAttribute('data-slide-idx') || '0', 10);
                                showSlide(idx);
                                schedule();
                            });
                        });

                        box.addEventListener('mouseenter', function () { paused = true; });
                        box.addEventListener('mouseleave', function () { paused = false; });
                        box.addEventListener('focusin', function () { paused = true; });
                        box.addEventListener('focusout', function () { paused = false; });

                        schedule();
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', startRotators);
                } else {
                    startRotators();
                }
            })();
            </script>
            <?php
        }
        return trim(ob_get_clean());
    }
}

if (!function_exists('pronto_get_home_ad')) {
    function pronto_get_home_ad(PDO $pdo, int $adv_id) {
        try {
            $st = $pdo->prepare("SELECT * FROM tbl_advertisement_home WHERE adv_id = ? LIMIT 1");
            $st->execute([$adv_id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return pronto_is_adv_visible($row) ? $row : null;
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('pronto_get_sidebar_ads')) {
    function pronto_get_sidebar_ads(PDO $pdo, string $location) {
        try {
            $st = $pdo->prepare("SELECT * FROM tbl_advertisement_sidebar WHERE adv_location = ? ORDER BY adv_id DESC");
            $st->execute([$location]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            $visible = array_values(array_filter($rows, 'pronto_is_adv_visible'));
            shuffle($visible);
            return $visible;
        } catch (Exception $e) {
            return [];
        }
    }
}

if (!function_exists('pronto_get_category_ads')) {
    function pronto_get_category_ads(PDO $pdo) {
        try {
            $st = $pdo->query("SELECT * FROM tbl_advertisement_category ORDER BY adv_id DESC");
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            $visible = array_values(array_filter($rows, 'pronto_is_adv_visible'));
            shuffle($visible);
            return $visible;
        } catch (Exception $e) {
            return [];
        }
    }
}
