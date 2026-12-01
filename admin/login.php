<?php
ob_start();
session_start();
include("config.php");

// Se já estiver autenticado, vai direto para o painel
if (!empty($_SESSION['user'])) {
    header("location: index.php");
    exit;
}

$is_ajax_login = (
    (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (($_POST['is_ajax'] ?? '') === '1')
);

$error_message = '';
$error_type    = 'error'; // 'error' | 'locked'
$error_field   = '';

if (isset($_POST['form1']) || $is_ajax_login) {
    $client_ip   = pronto_security_get_ip();
    $email_input = trim((string)($_POST['email'] ?? ''));
    $pass_input  = (string)($_POST['password'] ?? '');

    // 1. Verifica bloqueio ativo por força bruta (Lockout)
    $lockout = pronto_security_check_login_lockout($pdo, $client_ip, $email_input);
    if (!empty($lockout['locked'])) {
        $error_type    = 'locked';
        $error_message = "Acesso temporariamente bloqueado por excesso de tentativas inválidas. Aguarde {$lockout['minutes_left']} minuto(s) e tente novamente.";
    } elseif ($email_input === '' || $pass_input === '') {
        $error_field   = ($email_input === '') ? 'email' : 'password';
        $error_message = 'Informe seu e-mail e sua senha para continuar.';
    } else {
        $statement = $pdo->prepare("SELECT * FROM tbl_user WHERE email = ? AND status = ?");
        $statement->execute([$email_input, 'Active']);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            pronto_security_record_login_failure($pdo, $client_ip, $email_input);
            $error_field   = 'email';
            $error_message = 'E-mail não encontrado ou usuário inativo.';
        } elseif ($row['password'] !== md5($pass_input)) {
            pronto_security_record_login_failure($pdo, $client_ip, $email_input);
            $error_field   = 'password';
            $error_message = 'Senha incorreta. Confira seus dados e tente novamente.';
        } else {
            // Sucesso: limpa tentativas, regenera sessão e autentica
            pronto_security_record_login_success($pdo, $client_ip, $email_input);
            session_regenerate_id(true);
            $_SESSION['user'] = $row;

            $first_name = explode(' ', trim((string)($row['full_name'] ?? 'Administrador')))[0];

            if ($is_ajax_login) {
                while (ob_get_level() > 0) { ob_end_clean(); }
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'status'   => 'success',
                    'message'  => "Acesso autorizado. Bem-vindo(a), {$first_name}.",
                    'redirect' => 'index.php'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            header("location: index.php");
            exit;
        }
    }

    if ($is_ajax_login && $error_message !== '') {
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => $error_type,
            'field'   => $error_field,
            'message' => $error_message
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Preloader e Configurações Básicas do Sistema
if (file_exists(__DIR__ . '/../inc/preloader_helper.php')) {
    require_once(__DIR__ . '/../inc/preloader_helper.php');
    if (isset($pdo) && $pdo instanceof PDO) {
        pronto_ensure_preloader_columns($pdo);
    }
}

$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id = 1");
$statement->execute();
$config          = $statement->fetch(PDO::FETCH_ASSOC) ?: [];
$favicon         = $config['favicon'] ?? 'favicon.png';
$empresa         = trim((string)($config['empresa'] ?? '')) ?: 'Pronto Saúde';
$logo            = $config['logo'] ?? '';
$logo_dark       = !empty($config['logo_dark']) ? $config['logo_dark'] : (file_exists(__DIR__ . '/../assets/uploads/logo-dark.png') ? 'logo-dark.png' : $logo);
$contact_address = trim(strip_tags((string)($config['contact_address'] ?? '')));

// Saudação contextual em Português
$hora_atual = (int)date('G');
if ($hora_atual >= 5 && $hora_atual < 12) {
    $saudacao = 'Bom dia';
} elseif ($hora_atual >= 12 && $hora_atual < 18) {
    $saudacao = 'Boa tarde';
} else {
    $saudacao = 'Boa noite';
}

$dias_pt  = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
$meses_pt = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$data_extenso = ucfirst($dias_pt[(int)date('w')]) . ', ' . date('d') . ' de ' . $meses_pt[(int)date('n')];

$has_logo      = (!empty($logo) && file_exists(__DIR__ . '/../assets/uploads/' . $logo));
$has_logo_dark = (!empty($logo_dark) && file_exists(__DIR__ . '/../assets/uploads/' . $logo_dark));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Acesso Administrativo | <?= htmlspecialchars($empresa); ?></title>

	<!-- Inicialização Instantânea do Tema (Zero FOUC) -->
	<script>
		(function () {
			try {
				var stored = localStorage.getItem('pronto_admin_theme') || localStorage.getItem('theme');
				var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
				var resolved = (!stored || stored === 'auto') ? (prefersDark ? 'dark' : 'light') : stored;
				document.documentElement.setAttribute('data-bs-theme', resolved);
			} catch (e) {}
		})();
	</script>

	<!-- Favicon -->
	<link href="<?= BASE_URL; ?>assets/uploads/<?= htmlspecialchars($favicon); ?>" rel="shortcut icon" type="image/png">

	<!-- Fontes e Ícones do Painel -->
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css">
	<link rel="stylesheet" href="css/bootstrap-icons.min.css">

	<!-- Core AdminLTE 4 + Tokens Oficiais Pronto Saúde -->
	<link rel="stylesheet" href="css/adminlte4.min.css">
	<link rel="stylesheet" href="css/toastr.min.css">
	<link rel="stylesheet" href="css/adminlte4-compat.css?v=<?= time(); ?>">

	<style>
		html, body {
			height: 100%;
			margin: 0;
			font-family: 'Source Sans 3', system-ui, -apple-system, sans-serif;
		}

		.ps-auth-shell {
			min-height: 100vh;
			display: grid;
			grid-template-columns: 1fr;
			background-color: var(--bs-body-bg);
		}
		@media (min-width: 992px) {
			.ps-auth-shell {
				grid-template-columns: 46% 54%;
			}
		}
		@media (min-width: 1280px) {
			.ps-auth-shell {
				grid-template-columns: 48% 52%;
			}
		}

		/* Coluna Esquerda: Fotografia Institucional + Tipografia Editorial */
		.ps-auth-media {
			position: relative;
			display: none;
			flex-direction: column;
			justify-content: space-between;
			padding: 2.5rem 3rem;
			background-color: #0b1320;
			background-image:
				linear-gradient(180deg, rgba(11, 19, 32, 0.80) 0%, rgba(11, 19, 32, 0.22) 48%, rgba(11, 19, 32, 0.92) 100%),
				url('../assets/images/login/teletriagem.jpg');
			background-size: cover;
			background-position: center;
			color: #f8fafc;
			overflow: hidden;
		}
		@media (min-width: 992px) {
			.ps-auth-media {
				display: flex;
			}
		}
		.ps-auth-media::after {
			content: "";
			position: absolute;
			inset: 0;
			background: radial-gradient(circle at 12% 88%, rgba(10, 107, 116, 0.34), transparent 52%);
			pointer-events: none;
		}
		.ps-auth-media-top,
		.ps-auth-media-bottom {
			position: relative;
			z-index: 2;
		}
		.ps-auth-media-logo {
			max-height: 44px;
			max-width: 210px;
			width: auto;
			object-fit: contain;
		}
		.ps-auth-eyebrow {
			display: inline-flex;
			align-items: center;
			gap: 0.6rem;
			font-size: 0.78rem;
			font-weight: 700;
			letter-spacing: 0.08em;
			text-transform: uppercase;
			color: #5eead4;
			margin-bottom: 0.75rem;
		}
		.ps-auth-eyebrow::before {
			content: "";
			width: 22px;
			height: 2px;
			background-color: #10b981;
			border-radius: 2px;
		}
		.ps-auth-media-title {
			font-size: 1.95rem;
			font-weight: 700;
			line-height: 1.18;
			letter-spacing: -0.02em;
			color: #ffffff;
			margin-bottom: 0.65rem;
		}
		.ps-auth-media-desc {
			font-size: 0.98rem;
			line-height: 1.55;
			color: rgba(241, 245, 249, 0.84);
			max-width: 430px;
			margin-bottom: 0;
		}
		.ps-auth-media-meta {
			margin-top: 1.5rem;
			padding-top: 1rem;
			border-top: 1px solid rgba(255, 255, 255, 0.14);
			font-size: 0.84rem;
			color: rgba(226, 232, 240, 0.78);
			display: flex;
			align-items: center;
			gap: 0.5rem;
		}

		/* Coluna Direita: Superfície Padronizada do Painel */
		.ps-auth-panel {
			display: flex;
			flex-direction: column;
			justify-content: space-between;
			min-height: 100vh;
			background-color: #ffffff;
			color: var(--bs-body-color);
			transition: background-color 0.2s ease, color 0.2s ease;
		}
		[data-bs-theme="dark"] .ps-auth-panel {
			background-color: #0b1320;
		}

		.ps-auth-topbar {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 1rem;
			padding: 1.15rem 1.5rem;
		}
		@media (min-width: 768px) {
			.ps-auth-topbar {
				padding: 1.35rem 2.5rem;
			}
		}
		.ps-auth-mobile-brand img {
			max-height: 36px;
			max-width: 170px;
			width: auto;
			object-fit: contain;
		}
		[data-bs-theme="dark"] .ps-brand-for-light { display: none; }
		[data-bs-theme="dark"] .ps-brand-for-dark  { display: inline-block; }
		:root:not([data-bs-theme="dark"]) .ps-brand-for-dark,
		[data-bs-theme="light"] .ps-brand-for-dark { display: none; }
		:root:not([data-bs-theme="dark"]) .ps-brand-for-light,
		[data-bs-theme="light"] .ps-brand-for-light { display: inline-block; }

		.ps-auth-top-actions {
			display: flex;
			align-items: center;
			gap: 0.5rem;
			margin-left: auto;
		}
		.ps-auth-link-site {
			display: inline-flex;
			align-items: center;
			gap: 0.4rem;
			height: 36px;
			padding: 0 0.85rem;
			border-radius: 0.5rem;
			font-size: 0.86rem;
			font-weight: 600;
			color: var(--bs-secondary-color);
			text-decoration: none;
			border: 1px solid var(--bs-border-color);
			background: transparent;
			transition: all 0.18s ease;
		}
		.ps-auth-link-site .theme-icon-active {
			margin-top: 0 !important;
			margin-bottom: 0 !important;
		}
		.ps-auth-link-site:hover {
			color: var(--ps-primary);
			border-color: var(--ps-primary);
			background-color: var(--ps-primary-subtle);
		}
		[data-bs-theme="dark"] .ps-auth-link-site:hover {
			color: #5eead4;
			border-color: var(--ps-primary-light);
		}

		.ps-auth-main {
			flex: 1;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 1.5rem 1.5rem 2rem;
		}
		.ps-auth-box {
			width: 100%;
			max-width: 396px;
		}

		.ps-auth-greeting {
			font-size: 0.82rem;
			font-weight: 600;
			color: var(--ps-primary);
			margin-bottom: 0.35rem;
		}
		[data-bs-theme="dark"] .ps-auth-greeting {
			color: #5eead4;
		}
		.ps-auth-heading {
			font-size: 1.75rem;
			font-weight: 700;
			letter-spacing: -0.02em;
			color: var(--bs-heading-color);
			margin-bottom: 0.35rem;
		}
		.ps-auth-subheading {
			font-size: 0.94rem;
			color: var(--bs-secondary-color);
			margin-bottom: 1.75rem;
		}

		/* Inputs Limpos e Padronizados com adminlte4-compat (.input-group nativo) */
		.ps-auth-box {
			--ps-input-height: 46px;
			--ps-input-radius: 0.55rem;
		}
		.ps-auth-label {
			font-size: 0.86rem;
			font-weight: 600;
			color: var(--bs-emphasis-color);
			margin-bottom: 0.4rem;
		}
		.ps-auth-box .input-group-text {
			min-width: 44px;
			border-color: var(--ps-input-border) !important;
			transition: border-color 0.2s ease, color 0.2s ease;
		}
		.ps-auth-box .input-group .form-control {
			padding: 0.55rem 0.9rem !important;
			font-size: 0.95rem !important;
		}
		.ps-auth-box .input-group:focus-within .input-group-text,
		.ps-auth-box .input-group:focus-within .form-control {
			border-color: var(--ps-primary) !important;
		}
		.ps-auth-box .input-group:focus-within {
			box-shadow: 0 0 0 0.22rem rgba(10, 107, 116, 0.16);
			border-radius: var(--ps-input-radius);
		}
		.ps-auth-box .input-group .form-control:focus {
			box-shadow: none !important;
		}
		.ps-auth-box .form-control.is-invalid {
			border-color: var(--ps-danger) !important;
		}
		.ps-auth-toggle-pass {
			cursor: pointer;
			transition: color 0.15s ease, background-color 0.15s ease;
		}
		.ps-auth-toggle-pass:hover {
			color: var(--ps-primary) !important;
		}
		[data-bs-theme="dark"] .ps-auth-toggle-pass:hover {
			color: #5eead4 !important;
		}
		/* Previne bloco azul/branco do autofill do Chrome/Edge */
		.ps-auth-box input:-webkit-autofill,
		.ps-auth-box input:-webkit-autofill:hover,
		.ps-auth-box input:-webkit-autofill:focus {
			-webkit-box-shadow: 0 0 0 1000px var(--ps-input-bg) inset !important;
			-webkit-text-fill-color: var(--ps-input-color) !important;
			caret-color: var(--ps-input-color);
			transition: background-color 5000s ease-in-out 0s;
		}

		.ps-caps-hint {
			display: none;
			align-items: center;
			gap: 0.35rem;
			font-size: 0.78rem;
			color: var(--bs-warning-text-emphasis);
			margin-top: 0.4rem;
		}
		.ps-caps-hint.is-visible {
			display: inline-flex;
		}

		.ps-auth-submit {
			height: 46px;
			background-color: #0a6b74;
			border-color: #0a6b74;
			color: #ffffff;
			font-weight: 700;
			font-size: 0.95rem;
			border-radius: 0.55rem;
			transition: background-color 0.18s ease, transform 0.15s ease, box-shadow 0.18s ease;
		}
		.ps-auth-submit:hover:not(:disabled) {
			background-color: #075259;
			border-color: #075259;
			color: #ffffff;
			transform: translateY(-1px);
			box-shadow: 0 6px 16px rgba(10, 107, 116, 0.25);
		}
		.ps-auth-submit:disabled {
			opacity: 0.78;
			cursor: wait;
		}

		.ps-auth-footer {
			padding: 1rem 1.5rem;
			border-top: 1px solid var(--bs-border-color);
			text-align: center;
			font-size: 0.82rem;
			color: var(--bs-secondary-color);
		}
		@media (min-width: 768px) {
			.ps-auth-footer {
				display: flex;
				align-items: center;
				justify-content: space-between;
				padding: 1rem 2.5rem;
				text-align: left;
			}
		}
	</style>
</head>

<body>
<?php
if (function_exists('pronto_render_preloader') && !empty($config)) {
    echo pronto_render_preloader($config, 'admin');
}
?>

	<div class="ps-auth-shell">
		<!-- Coluna Esquerda: Contexto Institucional Real -->
		<aside class="ps-auth-media" aria-label="Apresentação institucional">
			<div class="ps-auth-media-top">
				<?php if ($has_logo): ?>
					<img src="../assets/uploads/<?= htmlspecialchars($logo); ?>" alt="<?= htmlspecialchars($empresa); ?>" class="ps-auth-media-logo">
				<?php else: ?>
					<span class="fw-bold fs-4 text-white"><i class="bi bi-hospital me-2 text-info"></i><?= htmlspecialchars($empresa); ?></span>
				<?php endif; ?>
			</div>

			<div class="ps-auth-media-bottom">
				<div class="ps-auth-eyebrow">Painel Administrativo</div>
				<h2 class="ps-auth-media-title"><?= htmlspecialchars($empresa); ?></h2>
				<p class="ps-auth-media-desc">
					Gerenciamento de corpo clínico, especialidades, vagas, conteúdos e configurações do portal institucional.
				</p>
				<?php if ($contact_address !== ''): ?>
				<div class="ps-auth-media-meta">
					<i class="bi bi-geo-alt"></i>
					<span><?= htmlspecialchars(mb_strimwidth($contact_address, 0, 95, '...')); ?></span>
				</div>
				<?php endif; ?>
			</div>
		</aside>

		<!-- Coluna Direita: Autenticação -->
		<main class="ps-auth-panel">
			<header class="ps-auth-topbar">
				<!-- Marca visível apenas no mobile/tablet -->
				<div class="ps-auth-mobile-brand d-lg-none">
					<?php if ($has_logo_dark || $has_logo): ?>
						<?php if ($has_logo_dark): ?>
							<img src="../assets/uploads/<?= htmlspecialchars($logo_dark); ?>" alt="<?= htmlspecialchars($empresa); ?>" class="ps-brand-for-light">
						<?php endif; ?>
						<?php if ($has_logo): ?>
							<img src="../assets/uploads/<?= htmlspecialchars($logo); ?>" alt="<?= htmlspecialchars($empresa); ?>" class="ps-brand-for-dark">
						<?php endif; ?>
					<?php else: ?>
						<span class="fw-bold fs-5 text-body"><?= htmlspecialchars($empresa); ?></span>
					<?php endif; ?>
				</div>

				<div class="ps-auth-top-actions">
					<a href="<?= BASE_URL; ?>" class="ps-auth-link-site" title="Voltar para o site público">
						<i class="bi bi-globe2"></i>
						<span class="d-none d-sm-inline">Ver site</span>
					</a>

					<!-- Seletor de Tema padronizado com pronto-global.js -->
					<div class="dropdown">
						<button class="ps-auth-link-site dropdown-toggle" id="bd-theme" type="button" aria-expanded="false" data-bs-toggle="dropdown" aria-label="Alternar Tema">
							<i class="bi bi-circle-half theme-icon-active"></i>
							<span class="d-none d-sm-inline" id="bd-theme-text">Tema</span>
						</button>
						<ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="bd-theme-text">
							<li>
								<button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-theme-value="light">
									<i class="bi bi-sun-fill text-warning"></i> Modo Claro
								</button>
							</li>
							<li>
								<button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-theme-value="dark">
									<i class="bi bi-moon-stars-fill text-info"></i> Modo Escuro
								</button>
							</li>
							<li>
								<button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-theme-value="auto">
									<i class="bi bi-circle-half text-secondary"></i> Automático
								</button>
							</li>
						</ul>
					</div>
				</div>
			</header>

			<section class="ps-auth-main">
				<div class="ps-auth-box">
					<div class="ps-auth-greeting"><?= htmlspecialchars($saudacao); ?> &middot; <?= htmlspecialchars($data_extenso); ?></div>
					<h1 class="ps-auth-heading">Entrar no painel</h1>
					<p class="ps-auth-subheading">Informe suas credenciais cadastradas para acessar a área restrita.</p>

					<form method="post" action="" id="formAdminLogin" novalidate>
						<?= pronto_security_honeypot_field(); ?>
						<input type="hidden" name="form1" value="1">

						<div class="mb-3">
							<label for="email" class="ps-auth-label">E-mail de acesso</label>
							<div class="input-group">
								<span class="input-group-text"><i class="bi bi-envelope"></i></span>
								<input type="email"
								       class="form-control no-mask"
								       id="email"
								       name="email"
								       autocomplete="username"
								       placeholder="seuemail@dominio.com.br"
								       value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>"
								       required
								       autofocus>
							</div>
						</div>

						<div class="mb-3">
							<div class="d-flex align-items-center justify-content-between mb-1">
								<label for="password" class="ps-auth-label mb-0">Senha</label>
								<a href="recover.php" class="text-decoration-none small fw-semibold" style="color: var(--ps-primary-light, #0a6b74);">
									Esqueceu a senha?
								</a>
							</div>
							<div class="input-group">
								<span class="input-group-text"><i class="bi bi-lock"></i></span>
								<input type="password"
								       class="form-control no-mask"
								       id="password"
								       name="password"
								       autocomplete="current-password"
								       placeholder="Digite sua senha"
								       required>
								<button type="button" class="input-group-text ps-auth-toggle-pass" id="btnTogglePassword" aria-label="Mostrar ou ocultar senha">
									<i class="bi bi-eye"></i>
								</button>
							</div>
							<div class="ps-caps-hint" id="psCapsHint">
								<i class="bi bi-capslock-fill"></i> Caps Lock ativado
							</div>
						</div>

						<div class="form-check mb-4">
							<input class="form-check-input" type="checkbox" id="rememberEmailCheck">
							<label class="form-check-label small text-body-secondary" for="rememberEmailCheck" style="cursor: pointer;">
								Lembrar meu e-mail neste dispositivo
							</label>
						</div>

						<div class="d-grid">
							<button type="submit" id="btnLoginSubmit" class="btn ps-auth-submit d-inline-flex align-items-center justify-content-center gap-2">
								<span>Acessar painel</span>
								<i class="bi bi-arrow-right"></i>
							</button>
						</div>
					</form>
				</div>
			</section>

			<footer class="ps-auth-footer">
				<div>&copy; <?= date('Y'); ?> <?= htmlspecialchars($empresa); ?>. Todos os direitos reservados.</div>
				<div class="mt-1 mt-md-0">
					Sistema desenvolvido por <a href="https://kdkhost.com.br" target="_blank" rel="noopener" class="text-decoration-none fw-semibold" style="color: var(--ps-primary-light, #0a6b74);">KDK Host</a>
				</div>
			</footer>
		</main>
	</div>

	<!-- Scripts Oficiais do Painel -->
	<script src="js/jquery-2.2.4.min.js"></script>
	<script src="js/bootstrap5.bundle.min.js"></script>
	<script src="js/sweetalert2.all.min.js"></script>
	<script src="js/toastr.min.js"></script>
	<script src="js/pronto-global.js"></script>

	<script>
	(function () {
		const form         = document.getElementById('formAdminLogin');
		const emailInput   = document.getElementById('email');
		const passInput    = document.getElementById('password');
		const toggleBtn    = document.getElementById('btnTogglePassword');
		const rememberChk  = document.getElementById('rememberEmailCheck');
		const capsHint     = document.getElementById('psCapsHint');
		const submitBtn    = document.getElementById('btnLoginSubmit');
		const REMEMBER_KEY = 'pronto_admin_saved_email';

		// Restaura e-mail salvo localmente (nunca a senha)
		try {
			const savedEmail = localStorage.getItem(REMEMBER_KEY);
			if (savedEmail && emailInput && !emailInput.value) {
				emailInput.value = savedEmail;
				if (rememberChk) rememberChk.checked = true;
				if (passInput) passInput.focus();
			}
		} catch (e) {}

		// Mostrar / ocultar senha
		if (toggleBtn && passInput) {
			toggleBtn.addEventListener('click', function () {
				const showing = passInput.type === 'text';
				passInput.type = showing ? 'password' : 'text';
				this.innerHTML = showing ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
				passInput.focus();
			});
		}

		// Aviso de Caps Lock ativo
		if (passInput && capsHint) {
			const checkCaps = function (ev) {
				if (typeof ev.getModifierState === 'function') {
					capsHint.classList.toggle('is-visible', !!ev.getModifierState('CapsLock'));
				}
			};
			passInput.addEventListener('keydown', checkCaps);
			passInput.addEventListener('keyup', checkCaps);
			passInput.addEventListener('blur', function () {
				capsHint.classList.remove('is-visible');
			});
		}

		// Limpa destaque de erro ao digitar
		[emailInput, passInput].forEach(function (el) {
			if (!el) return;
			el.addEventListener('input', function () {
				this.classList.remove('is-invalid');
			});
		});

		// Autenticação assíncrona via AJAX com feedback Toastr / SweetAlert2
		if (form) {
			form.addEventListener('submit', function (e) {
				e.preventDefault();

				const emailVal = emailInput ? emailInput.value.trim() : '';
				const passVal  = passInput ? passInput.value : '';

				if (!emailVal || !passVal) {
					if (!emailVal && emailInput) {
						emailInput.classList.add('is-invalid');
						emailInput.focus();
					} else if (!passVal && passInput) {
						passInput.classList.add('is-invalid');
						passInput.focus();
					}
					if (window.toastr) {
						toastr.warning('Informe seu e-mail e sua senha para acessar.', 'Campos obrigatórios');
					}
					return;
				}

				// Persiste ou remove o e-mail salvo conforme opção do usuário
				try {
					if (rememberChk && rememberChk.checked) {
						localStorage.setItem(REMEMBER_KEY, emailVal);
					} else {
						localStorage.removeItem(REMEMBER_KEY);
					}
				} catch (err) {}

				const originalHtml = submitBtn ? submitBtn.innerHTML : '';
				if (submitBtn) {
					submitBtn.disabled = true;
					submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Validando acesso...</span>';
				}

				const fd = new FormData(form);
				fd.append('is_ajax', '1');

				fetch('login.php', {
					method: 'POST',
					body: fd,
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				})
				.then(function (res) { return res.json(); })
				.then(function (data) {
					if (data && data.status === 'success') {
						if (window.toastr) {
							toastr.success(data.message || 'Acesso autorizado!', 'Bem-vindo');
						}
						setTimeout(function () {
							window.location.href = data.redirect || 'index.php';
						}, 450);
						return;
					}

					if (submitBtn) {
						submitBtn.disabled = false;
						submitBtn.innerHTML = originalHtml;
					}

					if (data && data.field === 'email' && emailInput) {
						emailInput.classList.add('is-invalid');
						emailInput.focus();
					} else if (data && data.field === 'password' && passInput) {
						passInput.classList.add('is-invalid');
						passInput.select();
					}

					const msg = (data && data.message) ? data.message : 'Não foi possível validar suas credenciais.';
					if (data && data.status === 'locked' && typeof Swal !== 'undefined') {
						Swal.fire({
							icon: 'warning',
							title: 'Acesso temporariamente bloqueado',
							text: msg,
							confirmButtonColor: '#0a6b74'
						});
					} else if (window.toastr) {
						toastr.error(msg, 'Falha no acesso');
					} else if (typeof Swal !== 'undefined') {
						Swal.fire({ icon: 'error', title: 'Falha no acesso', text: msg, confirmButtonColor: '#0a6b74' });
					}
				})
				.catch(function () {
					if (submitBtn) {
						submitBtn.disabled = false;
						submitBtn.innerHTML = originalHtml;
					}
					if (typeof Swal !== 'undefined') {
						Swal.fire({
							icon: 'error',
							title: 'Falha de comunicação',
							text: 'Não foi possível conectar ao servidor. Tente novamente em instantes.',
							confirmButtonColor: '#0a6b74'
						});
					}
				});
			});
		}

		// Mensagem de senha recém-redefinida (recover.php)
		<?php if (!empty($_GET['recovered']) && $_GET['recovered'] == '1'): ?>
		if (window.toastr) {
			toastr.success('Senha alterada com sucesso! Entre utilizando suas novas credenciais.', 'Pronto Saúde');
		}
		if (window.history && window.history.replaceState) {
			window.history.replaceState({}, document.title, 'login.php');
		}
		<?php endif; ?>

		<?php if (!empty($error_message)): ?>
		if (window.toastr) {
			toastr.error(<?= json_encode($error_message, JSON_UNESCAPED_UNICODE); ?>, 'Falha no acesso');
		}
		<?php endif; ?>
	})();
	</script>
</body>
</html>
