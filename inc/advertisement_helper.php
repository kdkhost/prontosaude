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

if (!function_exists('pronto_render_ad_banner')) {
    function pronto_render_ad_banner($ad, $options = []) {
        if (!pronto_is_adv_visible($ad)) {
            return '';
        }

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
        $maxWidth = $options['max_width'] ?? '100%';
        $wrapClass = $options['wrap_class'] ?? 'ps-ad-banner-box';
        $badgeText = $options['badge'] ?? 'Publicidade';

        $imgTag = '<img src="' . htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '" class="ps-ad-banner-img img-fluid" loading="lazy" decoding="async">';

        ob_start();
        ?>
        <div class="<?= htmlspecialchars($wrapClass, ENT_QUOTES, 'UTF-8'); ?>" style="max-width: <?= htmlspecialchars($maxWidth, ENT_QUOTES, 'UTF-8'); ?>;">
            <?php if ($badgeText !== ''): ?>
                <span class="ps-ad-badge"><i class="fas fa-bullhorn me-1"></i><?= htmlspecialchars($badgeText, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
            <?php if ($resolvedUrl !== ''): ?>
                <a href="<?= htmlspecialchars($resolvedUrl, ENT_QUOTES, 'UTF-8'); ?>"
                   class="ps-ad-banner-link"
                   <?= $isExternal ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
                   aria-label="<?= htmlspecialchars($alt, ENT_QUOTES, 'UTF-8'); ?>">
                    <?= $imgTag; ?>
                </a>
            <?php else: ?>
                <div class="ps-ad-banner-link">
                    <?= $imgTag; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return trim(ob_get_clean());
    }
}

if (!function_exists('pronto_render_ad_rotator')) {
    /**
     * Seleciona e renderiza UM banner aleatório entre os anúncios ativos a cada carregamento
     * da página, sem exibir indicadores (dots) nem empilhar múltiplos banners no mesmo local.
     */
    function pronto_render_ad_rotator(array $ads, array $options = []) {
        $visible = array_values(array_filter($ads, 'pronto_is_adv_visible'));
        if (empty($visible)) {
            return '';
        }

        if (count($visible) === 1) {
            return pronto_render_ad_banner($visible[0], $options);
        }

        $slotKey = 'ps_last_adv_' . md5(($options['slot'] ?? '') . '|' . ($options['default_alt'] ?? '') . '|' . ($options['max_width'] ?? '100%'));
        $pool = $visible;

        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION[$slotKey])) {
            $lastId = (int)$_SESSION[$slotKey];
            $filtered = array_values(array_filter($visible, function ($row) use ($lastId) {
                return (int)($row['adv_id'] ?? 0) !== $lastId;
            }));
            if (!empty($filtered)) {
                $pool = $filtered;
            }
        }

        $chosen = $pool[array_rand($pool)];

        if (session_status() === PHP_SESSION_ACTIVE && isset($chosen['adv_id'])) {
            $_SESSION[$slotKey] = (int)$chosen['adv_id'];
        }

        return pronto_render_ad_banner($chosen, $options);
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
