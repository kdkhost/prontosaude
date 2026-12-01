<?php
/**
 * Pronto Saúde - Renderizador Compartilhado para Páginas de Status do Portal
 * Páginas atendidas: 403.php, 404.php, 500.php e manutencao.php
 * Padrão: Editorial hospitalar limpo, Dark/Light automático e logo adaptativa.
 */

if (!function_exists('pronto_render_status_page')) {
    function pronto_render_status_page(?PDO $pdo, array $options) {
        $code        = (string)($options['code'] ?? '404');
        $eyebrow     = (string)($options['eyebrow'] ?? 'Aviso do Sistema');
        $title       = (string)($options['title'] ?? 'Página Indisponível');
        $description = (string)($options['description'] ?? '');
        $pageTitle   = (string)($options['page_title'] ?? ($code . ' | Pronto Saúde'));
        $accent      = (string)($options['accent'] ?? '#0a6b74');
        $actions     = $options['actions'] ?? [];
        $channels    = $options['channels'] ?? [];
        $showTime    = !empty($options['show_time']);

        $empresa   = 'Pronto Saúde';
        $logo      = '';
        $logo_dark = '';
        $favicon   = 'favicon.png';
        $telefone  = '(21) 98132-5441';
        $email     = 'contato@prontosaude.kdkhost.com.br';

        if ($pdo instanceof PDO) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM tbl_settings WHERE id = 1 LIMIT 1");
                $stmt->execute();
                $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
                $empresa   = trim((string)($row['empresa'] ?? '')) ?: $empresa;
                $logo      = (string)($row['logo'] ?? '');
                $logo_dark = !empty($row['logo_dark']) ? (string)$row['logo_dark'] : (file_exists(__DIR__ . '/../assets/uploads/logo-dark.png') ? 'logo-dark.png' : $logo);
                $favicon   = !empty($row['favicon']) ? (string)$row['favicon'] : $favicon;
                if (!empty($row['contact_phone'])) $telefone = trim((string)$row['contact_phone']);
                if (!empty($row['contact_email'])) $email    = trim((string)$row['contact_email']);
            } catch (Throwable $e) {}
        }

        $uploadsDir = __DIR__ . '/../assets/uploads/';
        if ($logo === '' && file_exists($uploadsDir . 'logo.png')) {
            $logo = 'logo.png';
        }
        if ($logo_dark === '' && file_exists($uploadsDir . 'logo-dark.png')) {
            $logo_dark = 'logo-dark.png';
        }
        $hasLogo       = ($logo !== '' && file_exists($uploadsDir . $logo));
        $hasLogoDark   = ($logo_dark !== '' && file_exists($uploadsDir . $logo_dark));
        $bothLogos     = ($hasLogo && $hasLogoDark);
        $baseUrl       = defined('BASE_URL') ? BASE_URL : '/';
        $phoneDigits   = preg_replace('/\D/', '', $telefone) ?: '21981325441';
        $waNumber      = (strpos($phoneDigits, '55') === 0) ? $phoneDigits : ('55' . $phoneDigits);
        $currentYear   = date('Y');
        $pageTitleFull = str_replace('{empresa}', $empresa, $pageTitle);
        ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= htmlspecialchars($pageTitleFull); ?></title>

	<script>
		(function () {
			try {
				var stored = localStorage.getItem('pronto_theme') || localStorage.getItem('pronto_admin_theme') || localStorage.getItem('theme');
				var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
				var resolved = (!stored || stored === 'auto') ? (prefersDark ? 'dark' : 'light') : stored;
				document.documentElement.setAttribute('data-bs-theme', resolved);
			} catch (e) {}
		})();
	</script>

	<link href="<?= htmlspecialchars($baseUrl); ?>assets/uploads/<?= htmlspecialchars($favicon); ?>" rel="shortcut icon" type="image/png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

	<style>
		:root, [data-bs-theme="light"] {
			--ps-st-bg: #f4f7f9;
			--ps-st-surface: #ffffff;
			--ps-st-border: #e2e8f0;
			--ps-st-title: #0f172a;
			--ps-st-text: #475569;
			--ps-st-muted: #64748b;
			--ps-st-subtle: #f8fafc;
			--ps-st-sec-btn: #f1f5f9;
			--ps-st-sec-hover: #e2e8f0;
			--ps-st-sec-text: #1e293b;
		}
		[data-bs-theme="dark"] {
			--ps-st-bg: #070d17;
			--ps-st-surface: #0b1320;
			--ps-st-border: #1e293b;
			--ps-st-title: #f8fafc;
			--ps-st-text: #cbd5e1;
			--ps-st-muted: #94a3b8;
			--ps-st-subtle: #111c2f;
			--ps-st-sec-btn: #162236;
			--ps-st-sec-hover: #1f304b;
			--ps-st-sec-text: #e2e8f0;
		}
		* { box-sizing: border-box; margin: 0; padding: 0; }
		body {
			font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
			background-color: var(--ps-st-bg);
			color: var(--ps-st-text);
			min-height: 100vh;
			display: flex;
			flex-direction: column;
			justify-content: space-between;
			padding: 1.5rem;
		}
		.ps-st-topbar {
			width: 100%;
			max-width: 720px;
			margin: 0 auto;
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 0.5rem 0 1.25rem;
		}
		.ps-st-brand img {
			max-height: 40px;
			max-width: 210px;
			width: auto;
			object-fit: contain;
		}
		[data-bs-theme="dark"] .ps-st-logo-light { display: none; }
		[data-bs-theme="dark"] .ps-st-logo-dark  { display: inline-block; }
		:root:not([data-bs-theme="dark"]) .ps-st-logo-dark,
		[data-bs-theme="light"] .ps-st-logo-dark { display: none; }
		:root:not([data-bs-theme="dark"]) .ps-st-logo-light,
		[data-bs-theme="light"] .ps-st-logo-light { display: inline-block; }

		.ps-st-main {
			flex: 1;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 1rem 0;
		}
		.ps-st-card {
			width: 100%;
			max-width: 720px;
			background-color: var(--ps-st-surface);
			border: 1px solid var(--ps-st-border);
			border-top: 4px solid <?= htmlspecialchars($accent); ?>;
			border-radius: 1rem;
			padding: 2.5rem;
			box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
		}
		@media (max-width: 575px) {
			.ps-st-card { padding: 1.75rem 1.35rem; }
		}
		.ps-st-eyebrow {
			display: inline-flex;
			align-items: center;
			gap: 0.5rem;
			font-size: 0.8rem;
			font-weight: 700;
			text-transform: uppercase;
			letter-spacing: 0.06em;
			color: <?= htmlspecialchars($accent); ?>;
			margin-bottom: 0.85rem;
		}
		.ps-st-code {
			font-size: 3.25rem;
			font-weight: 800;
			line-height: 1;
			letter-spacing: -0.04em;
			color: var(--ps-st-title);
			margin-bottom: 0.6rem;
		}
		.ps-st-title {
			font-size: 1.65rem;
			font-weight: 700;
			line-height: 1.25;
			color: var(--ps-st-title);
			margin-bottom: 0.75rem;
		}
		.ps-st-desc {
			font-size: 0.98rem;
			line-height: 1.65;
			color: var(--ps-st-text);
			margin-bottom: 1.75rem;
		}
		.ps-st-channels {
			background-color: var(--ps-st-subtle);
			border: 1px solid var(--ps-st-border);
			border-radius: 0.75rem;
			padding: 1.25rem;
			margin-bottom: 1.75rem;
		}
		.ps-st-channels-head {
			font-size: 0.92rem;
			font-weight: 700;
			color: var(--ps-st-title);
			margin-bottom: 0.35rem;
			display: flex;
			align-items: center;
			gap: 0.45rem;
		}
		.ps-st-channels-sub {
			font-size: 0.86rem;
			color: var(--ps-st-muted);
			margin-bottom: 1rem;
		}
		.ps-st-actions {
			display: flex;
			flex-wrap: wrap;
			gap: 0.75rem;
		}
		.ps-st-btn {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 0.5rem;
			padding: 0.72rem 1.25rem;
			border-radius: 0.55rem;
			font-size: 0.92rem;
			font-weight: 600;
			text-decoration: none;
			border: 1px solid transparent;
			transition: background-color 0.16s ease, transform 0.14s ease;
		}
		.ps-st-btn:hover { transform: translateY(-1px); }
		.ps-st-btn-primary {
			background-color: #0a6b74;
			color: #ffffff;
		}
		.ps-st-btn-primary:hover { background-color: #075259; }
		.ps-st-btn-secondary {
			background-color: var(--ps-st-sec-btn);
			border-color: var(--ps-st-border);
			color: var(--ps-st-sec-text);
		}
		.ps-st-btn-secondary:hover { background-color: var(--ps-st-sec-hover); }
		.ps-st-btn-whatsapp {
			background-color: #16a34a;
			color: #ffffff;
		}
		.ps-st-btn-whatsapp:hover { background-color: #15803d; }

		.ps-st-footer {
			width: 100%;
			max-width: 720px;
			margin: 0 auto;
			padding-top: 1rem;
			font-size: 0.82rem;
			color: var(--ps-st-muted);
			display: flex;
			flex-wrap: wrap;
			gap: 0.5rem 1.25rem;
			justify-content: space-between;
			align-items: center;
		}
	</style>
</head>
<body>
	<header class="ps-st-topbar">
		<a href="<?= htmlspecialchars($baseUrl); ?>" class="ps-st-brand" aria-label="<?= htmlspecialchars($empresa); ?>">
			<?php if ($bothLogos): ?>
				<img src="<?= htmlspecialchars($baseUrl); ?>assets/uploads/<?= htmlspecialchars($logo_dark); ?>" alt="<?= htmlspecialchars($empresa); ?>" class="ps-st-logo-light">
				<img src="<?= htmlspecialchars($baseUrl); ?>assets/uploads/<?= htmlspecialchars($logo); ?>" alt="<?= htmlspecialchars($empresa); ?>" class="ps-st-logo-dark">
			<?php elseif ($hasLogoDark): ?>
				<img src="<?= htmlspecialchars($baseUrl); ?>assets/uploads/<?= htmlspecialchars($logo_dark); ?>" alt="<?= htmlspecialchars($empresa); ?>">
			<?php elseif ($hasLogo): ?>
				<img src="<?= htmlspecialchars($baseUrl); ?>assets/uploads/<?= htmlspecialchars($logo); ?>" alt="<?= htmlspecialchars($empresa); ?>">
			<?php else: ?>
				<span style="font-weight:700;font-size:1.1rem;color:var(--ps-st-title);"><i class="bi bi-hospital"></i> <?= htmlspecialchars($empresa); ?></span>
			<?php endif; ?>
		</a>
	</header>

	<main class="ps-st-main">
		<section class="ps-st-card">
			<div class="ps-st-eyebrow"><?= htmlspecialchars($eyebrow); ?></div>
			<?php if ($code !== ''): ?>
				<div class="ps-st-code"><?= htmlspecialchars($code); ?></div>
			<?php endif; ?>
			<h1 class="ps-st-title"><?= htmlspecialchars($title); ?></h1>
			<p class="ps-st-desc"><?= htmlspecialchars($description); ?></p>

			<?php if (!empty($channels)): ?>
			<div class="ps-st-channels">
				<div class="ps-st-channels-head">
					<i class="bi bi-headset"></i> Atendimento Direto e Plantão
				</div>
				<div class="ps-st-channels-sub">
					Enquanto finalizamos a atualização, nossos canais de contato permanecem ativos:
				</div>
				<div class="ps-st-actions">
					<a href="https://wa.me/<?= htmlspecialchars($waNumber); ?>?text=<?= urlencode('Olá, estou entrando em contato através do portal ' . $empresa); ?>" target="_blank" rel="noopener" class="ps-st-btn ps-st-btn-whatsapp">
						<i class="bi bi-whatsapp"></i> WhatsApp
					</a>
					<a href="tel:<?= htmlspecialchars($phoneDigits); ?>" class="ps-st-btn ps-st-btn-secondary">
						<i class="bi bi-telephone"></i> <?= htmlspecialchars($telefone); ?>
					</a>
					<a href="mailto:<?= htmlspecialchars($email); ?>" class="ps-st-btn ps-st-btn-secondary">
						<i class="bi bi-envelope"></i> <?= htmlspecialchars($email); ?>
					</a>
				</div>
			</div>
			<?php endif; ?>

			<?php if (!empty($actions)): ?>
			<div class="ps-st-actions">
				<?php foreach ($actions as $act):
					$href = str_replace(['{base}', '{wa}'], [$baseUrl, 'https://wa.me/' . $waNumber], (string)($act['href'] ?? $baseUrl));
					$cls  = 'ps-st-btn ' . (string)($act['class'] ?? 'ps-st-btn-secondary');
					$ext  = !empty($act['external']) ? ' target="_blank" rel="noopener"' : '';
				?>
				<a href="<?= htmlspecialchars($href); ?>" class="<?= htmlspecialchars($cls); ?>"<?= $ext; ?>>
					<?php if (!empty($act['icon'])): ?><i class="<?= htmlspecialchars($act['icon']); ?>"></i><?php endif; ?>
					<span><?= htmlspecialchars((string)($act['label'] ?? 'Continuar')); ?></span>
				</a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</section>
	</main>

	<footer class="ps-st-footer">
		<div>&copy; <?= $currentYear; ?> <?= htmlspecialchars($empresa); ?>.</div>
		<?php if ($showTime): ?>
			<div><i class="bi bi-clock"></i> Horário de Brasília: <?= date('d/m/Y H:i'); ?></div>
		<?php endif; ?>
	</footer>
</body>
</html>
        <?php
    }
}
