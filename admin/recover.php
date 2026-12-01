<?php
ob_start();
session_start();
include("config.php");
include("functions.php");
include("../assets/PHPmailer/email.php");

// Garante auto-migração das colunas token e token_time em tbl_user
if (function_exists('pronto_ensure_user_recovery_columns')) {
    pronto_ensure_user_recovery_columns($pdo);
} else {
    try {
        $pdo->query("SELECT token FROM tbl_user LIMIT 1");
    } catch (Exception $e) {
        try {
            $pdo->query("ALTER TABLE tbl_user ADD COLUMN token VARCHAR(255) NULL DEFAULT ''");
        } catch (Exception $e2) {}
    }
    try {
        $pdo->query("SELECT token_time FROM tbl_user LIMIT 1");
    } catch (Exception $e) {
        try {
            $pdo->query("ALTER TABLE tbl_user ADD COLUMN token_time INT NULL DEFAULT 0");
        } catch (Exception $e2) {}
    }
}

$error_message = '';
$success_message = '';
$GET  = $_GET ?? [];
$POST = $_POST ?? [];

// Detecção de requisição AJAX
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($POST['ajax']) && $POST['ajax'] == '1')
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

// Preloader e Configurações Básicas
if (file_exists(__DIR__ . '/../inc/preloader_helper.php')) {
    require_once(__DIR__ . '/../inc/preloader_helper.php');
    if (!$is_ajax && isset($pdo) && $pdo instanceof PDO) {
        pronto_ensure_preloader_columns($pdo);
    }
}

$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
$statement->execute();
$config          = $statement->fetch(PDO::FETCH_ASSOC) ?: [];
$logo            = $config['logo'] ?? '';
$logo_dark       = !empty($config['logo_dark']) ? $config['logo_dark'] : (file_exists(__DIR__ . '/../assets/uploads/logo-dark.png') ? 'logo-dark.png' : $logo);
$favicon         = $config['favicon'] ?? 'favicon.png';
$empresa         = trim((string)($config['empresa'] ?? '')) ?: 'Pronto Saúde';
$contact_address = trim(strip_tags((string)($config['contact_address'] ?? '')));

// Validação do Token recebido por link de e-mail (GET)
$ValidaToken = false;
$email_decoded = '';
$token_param = trim($GET['tk'] ?? '');
$email_encoded_param = trim($GET['e'] ?? '');

if (!empty($token_param) && !empty($email_encoded_param)) {
    $email_decoded = base64_decode($email_encoded_param);
    if (filter_var($email_decoded, FILTER_VALIDATE_EMAIL)) {
        try {
            $statement = $pdo->prepare("SELECT id, full_name, email, token, token_time, status FROM tbl_user WHERE email=? AND token=? AND token != '' AND status=?");
            $statement->execute([$email_decoded, $token_param, 'Active']);
            $user_row = $statement->fetch(PDO::FETCH_ASSOC);

            if ($user_row) {
                $token_time = (int)($user_row['token_time'] ?? 0);
                // Validade de 2 horas (7200 segundos)
                if ($token_time > 0 && (time() - $token_time > 7200)) {
                    $error_message = 'Este link de recuperação expirou (validade máxima de 2 horas). Por favor, solicite um novo link.';
                    $ValidaToken = false;
                } else {
                    $ValidaToken = true;
                }
            } else {
                $error_message = 'Link de recuperação inválido ou já utilizado. Solicite uma nova recuperação se necessário.';
            }
        } catch (Exception $e) {
            error_log("Erro ao validar token de recuperação: " . $e->getMessage());
            $error_message = 'Não foi possível validar o link no momento. Tente novamente.';
        }
    } else {
        $error_message = 'Parâmetros de recuperação inválidos ou corrompidos.';
    }
}

// ========================================================
// AÇÃO 1: Solicitar link de recuperação por e-mail
// ========================================================
if (isset($POST['send']) || (isset($POST['action']) && $POST['action'] === 'send')) {
    if (empty($POST['email'])) {
        $error_message = 'Por favor, informe seu endereço de e-mail.';
    } else {
        $email = strip_tags(trim($POST['email']));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Por favor, informe um endereço de e-mail válido.';
        } else {
            try {
                $statement = $pdo->prepare("SELECT id, full_name, email, status FROM tbl_user WHERE email=? AND status=?");
                $statement->execute([$email, 'Active']);
                $user = $statement->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    $error_message = 'E-mail não encontrado ou usuário inativo no sistema.';
                } else {
                    $token = bin2hex(random_bytes(32));
                    $now = time();
                    $email_encoded = base64_encode($email);

                    try {
                        $statement = $pdo->prepare("UPDATE tbl_user SET token=?, token_time=? WHERE id=?");
                        $statement->execute([$token, $now, $user['id']]);
                    } catch (PDOException $pe) {
                        try {
                            $pdo->query("ALTER TABLE tbl_user ADD COLUMN token VARCHAR(255) NULL DEFAULT ''");
                            $pdo->query("ALTER TABLE tbl_user ADD COLUMN token_time INT NULL DEFAULT 0");
                            $statement = $pdo->prepare("UPDATE tbl_user SET token=?, token_time=? WHERE id=?");
                            $statement->execute([$token, $now, $user['id']]);
                        } catch (Exception $pe2) {
                            error_log("Falha crítica ao atualizar token em tbl_user: " . $pe2->getMessage());
                        }
                    }

                    $base = rtrim(BASE_URL, '/') . '/';
                    $linkrecover = $base . "admin/recover.php?tk={$token}&e=" . urlencode($email_encoded);

                    $html = "<div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>";
                    $html .= "<h2 style='color: #0a6b74; margin-top: 0;'>Recuperação de Acesso - " . htmlspecialchars($empresa) . "</h2>";
                    $html .= "<p>Olá, <strong>" . htmlspecialchars($user['full_name']) . "</strong>,</p>";
                    $html .= "<p>Recebemos uma solicitação para redefinir sua senha de acesso ao Painel Administrativo.</p>";
                    $html .= "<p>Para cadastrar uma nova senha, clique no botão abaixo (válido por <strong>2 horas</strong>):</p>";
                    $html .= "<p style='margin: 30px 0; text-align: center;'>";
                    $html .= "<a href='{$linkrecover}' style='display:inline-block;padding:12px 28px;background-color:#0a6b74;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;font-size:15px;'>Redefinir Minha Senha</a>";
                    $html .= "</p>";
                    $html .= "<p style='color: #666; font-size: 13px;'>Se o botão não abrir, copie e cole este endereço no navegador:<br>";
                    $html .= "<a href='{$linkrecover}' style='color: #0a6b74; word-break: break-all;'>{$linkrecover}</a></p>";
                    $html .= "<hr style='border: none; border-top: 1px solid #eee; margin: 25px 0;'>";
                    $html .= "<p style='color: #999; font-size: 12px;'>Caso não tenha feito esta solicitação, desconsidere este e-mail.</p>";
                    $html .= "</div>";

                    $email_send = SendMail($user['email'], $user['full_name'], "Recuperação de Senha - {$empresa}", $html);
                    if ($email_send) {
                        $success_message = "Enviamos um link de redefinição para o seu e-mail. Confira também a caixa de spam.";
                    } else {
                        error_log("Falha de envio SendMail para: " . $user['email']);
                        $error_message = "Não foi possível enviar o e-mail no momento. Tente novamente ou contate o suporte.";
                    }
                }
            } catch (Exception $e) {
                error_log("Erro no fluxo de recuperação de senha: " . $e->getMessage());
                $error_message = "Ocorreu um erro ao processar a solicitação. Tente novamente.";
            }
        }
    }

    if ($is_ajax) {
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            !empty($error_message)
                ? ['success' => false, 'message' => $error_message]
                : ['success' => true, 'message' => $success_message],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }
}

// ========================================================
// AÇÃO 2: Redefinição da Senha com Validação de Token
// ========================================================
if (isset($POST['recover']) || (isset($POST['action']) && $POST['action'] === 'recover')) {
    $password   = strip_tags(trim($POST['password'] ?? ''));
    $repassword = strip_tags(trim($POST['re_password'] ?? ''));
    $email      = strip_tags(trim($POST['email'] ?? ''));
    $token      = strip_tags(trim($POST['token'] ?? ''));

    if (empty($password) || empty($repassword)) {
        $error_message = 'Preencha e confirme sua nova senha.';
    } elseif (strlen($password) < 6) {
        $error_message = 'A nova senha deve ter pelo menos 6 caracteres.';
    } elseif ($password !== $repassword) {
        $error_message = 'As senhas digitadas não coincidem.';
    } elseif (empty($email) || empty($token)) {
        $error_message = 'Parâmetros de validação inválidos. Solicite um novo link.';
    } else {
        try {
            $statement = $pdo->prepare("SELECT id, full_name, email, token_time FROM tbl_user WHERE email=? AND token=? AND token != '' AND status=?");
            $statement->execute([$email, $token, 'Active']);
            $user = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $error_message = 'Token de recuperação inválido ou expirado. Solicite um novo link.';
            } else {
                $token_time = (int)($user['token_time'] ?? 0);
                if ($token_time > 0 && (time() - $token_time > 7200)) {
                    $error_message = 'Este link de recuperação expirou (validade de 2 horas). Solicite um novo link.';
                } else {
                    $statement = $pdo->prepare("UPDATE tbl_user SET password=?, token='', token_time=0 WHERE id=?");
                    $statement->execute([md5($password), $user['id']]);

                    $html = "<div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>";
                    $html .= "<h2 style='color: #0a6b74; margin-top: 0;'>Senha Redefinida com Sucesso</h2>";
                    $html .= "<p>Olá, <strong>" . htmlspecialchars($user['full_name']) . "</strong>,</p>";
                    $html .= "<p>Sua senha de acesso ao painel da <strong>" . htmlspecialchars($empresa) . "</strong> foi alterada com sucesso.</p>";
                    $html .= "<p style='color: #c00;'><small>Se você não reconhece esta alteração, entre em contato com a administração.</small></p>";
                    $html .= "</div>";
                    SendMail($user['email'], $user['full_name'], "Senha Redefinida - {$empresa}", $html);

                    if ($is_ajax) {
                        while (ob_get_level() > 0) { ob_end_clean(); }
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode([
                            'success'  => true,
                            'message'  => 'Senha alterada com sucesso! Redirecionando para o login...',
                            'redirect' => 'login.php?recovered=1'
                        ], JSON_UNESCAPED_UNICODE);
                        exit;
                    }

                    header("location: login.php?recovered=1");
                    exit;
                }
            }
        } catch (Exception $e) {
            error_log("Erro ao redefinir senha em recover.php: " . $e->getMessage());
            $error_message = 'Ocorreu um erro ao atualizar a senha. Tente novamente.';
        }
    }

    if ($is_ajax) {
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $error_message], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$has_logo      = (!empty($logo) && file_exists(__DIR__ . '/../assets/uploads/' . $logo));
$has_logo_dark = (!empty($logo_dark) && file_exists(__DIR__ . '/../assets/uploads/' . $logo_dark));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= $ValidaToken ? 'Criar Nova Senha' : 'Recuperar Senha'; ?> | <?= htmlspecialchars($empresa); ?></title>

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

	<!-- Fontes e Ícones -->
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css">
	<link rel="stylesheet" href="css/bootstrap-icons.min.css">

	<!-- Core AdminLTE 4 + Tokens Oficiais + Autenticação -->
	<link rel="stylesheet" href="css/adminlte4.min.css">
	<link rel="stylesheet" href="css/toastr.min.css">
	<link rel="stylesheet" href="css/adminlte4-compat.css?v=<?= time(); ?>">
	<link rel="stylesheet" href="css/pronto-auth.css?v=<?= time(); ?>">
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
				<div class="ps-auth-eyebrow">Recuperação de Acesso</div>
				<h2 class="ps-auth-media-title"><?= htmlspecialchars($empresa); ?></h2>
				<p class="ps-auth-media-desc">
					<?= $ValidaToken
						? 'Link verificado. Defina uma nova senha forte com pelo menos 6 caracteres para retornar ao painel.'
						: 'Solicite o envio de um link seguro e temporário para redefinir sua senha administrativa.'; ?>
				</p>
				<?php if ($contact_address !== ''): ?>
				<div class="ps-auth-media-meta">
					<i class="bi bi-geo-alt"></i>
					<span><?= htmlspecialchars(mb_strimwidth($contact_address, 0, 95, '...')); ?></span>
				</div>
				<?php endif; ?>
			</div>
		</aside>

		<!-- Coluna Direita: Fluxo de Recuperação -->
		<main class="ps-auth-panel">
			<header class="ps-auth-topbar">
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
					<?php if ($ValidaToken): ?>
						<div class="ps-auth-greeting">Etapa final &middot; Token verificado</div>
						<h1 class="ps-auth-heading">Criar nova senha</h1>
						<p class="ps-auth-subheading">Defina sua nova senha de acesso para <strong><?= htmlspecialchars($email_decoded); ?></strong>.</p>

						<form method="post" action="" id="formRecoverPassword" novalidate>
							<input name="email" type="hidden" value="<?= htmlspecialchars($email_decoded); ?>">
							<input name="token" type="hidden" value="<?= htmlspecialchars($token_param); ?>">
							<input name="action" type="hidden" value="recover">

							<div class="mb-3">
								<label for="password" class="ps-auth-label">Nova senha</label>
								<div class="input-group">
									<span class="input-group-text"><i class="bi bi-lock"></i></span>
									<input type="password"
									       class="form-control no-mask"
									       id="password"
									       name="password"
									       placeholder="Mínimo de 6 caracteres"
									       required
									       autofocus
									       autocomplete="new-password">
									<button type="button" class="input-group-text ps-auth-toggle-pass" data-target="password" aria-label="Mostrar ou ocultar nova senha">
										<i class="bi bi-eye"></i>
									</button>
								</div>
								<div class="ps-caps-hint" id="psCapsHint">
									<i class="bi bi-capslock-fill"></i> Caps Lock ativado
								</div>
							</div>

							<div class="mb-4">
								<label for="re_password" class="ps-auth-label">Confirmar nova senha</label>
								<div class="input-group">
									<span class="input-group-text"><i class="bi bi-shield-check"></i></span>
									<input type="password"
									       class="form-control no-mask"
									       id="re_password"
									       name="re_password"
									       placeholder="Repita a nova senha"
									       required
									       autocomplete="new-password">
									<button type="button" class="input-group-text ps-auth-toggle-pass" data-target="re_password" aria-label="Mostrar ou ocultar confirmação da senha">
										<i class="bi bi-eye"></i>
									</button>
								</div>
								<div class="small mt-2 text-body-secondary" id="psMatchHint" style="display: none;"></div>
							</div>

							<div class="d-grid mb-3">
								<button type="submit" id="btnSubmitRecover" name="recover" class="btn ps-auth-submit d-inline-flex align-items-center justify-content-center gap-2">
									<i class="bi bi-check2-circle"></i>
									<span>Salvar nova senha</span>
								</button>
							</div>

							<div class="text-center mt-3">
								<a href="login.php" class="ps-auth-back-link">
									<i class="bi bi-arrow-left"></i> Voltar para o login
								</a>
							</div>
						</form>
					<?php else: ?>
						<div class="ps-auth-greeting">Redefinição de acesso</div>
						<h1 class="ps-auth-heading">Recuperar senha</h1>
						<p class="ps-auth-subheading">Informe o e-mail cadastrado para receber as instruções de troca de senha.</p>

						<form method="post" action="" id="formSendInstructions" novalidate>
							<input name="action" type="hidden" value="send">

							<div class="mb-4">
								<label for="email" class="ps-auth-label">E-mail cadastrado</label>
								<div class="input-group">
									<span class="input-group-text"><i class="bi bi-envelope"></i></span>
									<input type="email"
									       class="form-control no-mask"
									       id="email"
									       name="email"
									       placeholder="seuemail@dominio.com.br"
									       required
									       autofocus
									       autocomplete="username">
								</div>
							</div>

							<div class="d-grid mb-3">
								<button type="submit" id="btnSubmitSend" name="send" class="btn ps-auth-submit d-inline-flex align-items-center justify-content-center gap-2">
									<span>Enviar instruções</span>
									<i class="bi bi-send"></i>
								</button>
							</div>

							<div class="text-center mt-3">
								<a href="login.php" class="ps-auth-back-link">
									<i class="bi bi-arrow-left"></i> Lembrou a senha? Entrar no painel
								</a>
							</div>
						</form>
					<?php endif; ?>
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

	<!-- Scripts Oficiais -->
	<script src="js/jquery-2.2.4.min.js"></script>
	<script src="js/bootstrap5.bundle.min.js"></script>
	<script src="js/sweetalert2.all.min.js"></script>
	<script src="js/toastr.min.js"></script>
	<script src="js/pronto-global.js"></script>

	<script>
	(function () {
		// Mostrar / Ocultar senhas
		document.querySelectorAll('.ps-auth-toggle-pass').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var targetId = this.getAttribute('data-target');
				var input = document.getElementById(targetId);
				if (!input) return;
				var show = input.type === 'password';
				input.type = show ? 'text' : 'password';
				this.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
				input.focus();
			});
		});

		// Aviso de Caps Lock e correspondência de senhas em tempo real
		var passEl   = document.getElementById('password');
		var repassEl = document.getElementById('re_password');
		var capsHint = document.getElementById('psCapsHint');
		var matchEl  = document.getElementById('psMatchHint');

		if (passEl && capsHint) {
			var checkCaps = function (ev) {
				if (typeof ev.getModifierState === 'function') {
					capsHint.classList.toggle('is-visible', !!ev.getModifierState('CapsLock'));
				}
			};
			passEl.addEventListener('keydown', checkCaps);
			passEl.addEventListener('keyup', checkCaps);
			passEl.addEventListener('blur', function () { capsHint.classList.remove('is-visible'); });
		}

		function updateMatchHint() {
			if (!passEl || !repassEl || !matchEl) return;
			var p = passEl.value;
			var r = repassEl.value;
			passEl.classList.remove('is-invalid');
			repassEl.classList.remove('is-invalid');
			if (!r) {
				matchEl.style.display = 'none';
				return;
			}
			matchEl.style.display = 'block';
			if (p === r) {
				matchEl.className = 'small mt-2 text-success fw-semibold';
				matchEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>As senhas coincidem.';
			} else {
				matchEl.className = 'small mt-2 text-danger';
				matchEl.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>As senhas ainda não coincidem.';
			}
		}
		if (passEl && repassEl) {
			passEl.addEventListener('input', updateMatchHint);
			repassEl.addEventListener('input', updateMatchHint);
		}

		// Etapa 1: Solicitação de link via AJAX
		var formSend = document.getElementById('formSendInstructions');
		if (formSend) {
			formSend.addEventListener('submit', function (e) {
				e.preventDefault();
				var btn = document.getElementById('btnSubmitSend');
				var originalHtml = btn ? btn.innerHTML : '';
				var emailInput = document.getElementById('email');
				var emailVal = (emailInput ? emailInput.value : '').trim();

				if (!emailVal) {
					if (emailInput) { emailInput.classList.add('is-invalid'); emailInput.focus(); }
					if (window.toastr) toastr.warning('Informe seu endereço de e-mail cadastrado.', 'Campo obrigatório');
					return;
				}
				if (emailInput) emailInput.classList.remove('is-invalid');

				if (btn) {
					btn.disabled = true;
					btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Enviando instruções...</span>';
				}

				var fd = new FormData(formSend);
				fd.append('ajax', '1');

				fetch('recover.php', {
					method: 'POST',
					body: fd,
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				})
				.then(function (r) { return r.json(); })
				.then(function (data) {
					if (btn) { btn.disabled = false; btn.innerHTML = originalHtml; }
					if (data && data.success) {
						if (emailInput) emailInput.value = '';
						if (typeof Swal !== 'undefined') {
							Swal.fire({
								icon: 'success',
								title: 'Instruções enviadas',
								text: data.message,
								confirmButtonColor: '#0a6b74'
							});
						} else if (window.toastr) {
							toastr.success(data.message, 'Pronto Saúde');
						}
					} else {
						if (window.toastr) {
							toastr.error((data && data.message) || 'Erro ao enviar instruções.', 'Atenção');
						}
					}
				})
				.catch(function () {
					if (btn) { btn.disabled = false; btn.innerHTML = originalHtml; }
					if (typeof Swal !== 'undefined') {
						Swal.fire({ icon: 'error', title: 'Falha de comunicação', text: 'Erro de conexão com o servidor. Tente novamente.', confirmButtonColor: '#0a6b74' });
					}
				});
			});
		}

		// Etapa 2: Redefinição de senha via AJAX
		var formRecover = document.getElementById('formRecoverPassword');
		if (formRecover) {
			formRecover.addEventListener('submit', function (e) {
				e.preventDefault();
				var btn = document.getElementById('btnSubmitRecover');
				var originalHtml = btn ? btn.innerHTML : '';
				var pass = (passEl ? passEl.value : '').trim();
				var repass = (repassEl ? repassEl.value : '').trim();

				if (!pass || !repass) {
					if (window.toastr) toastr.warning('Preencha e confirme sua nova senha.', 'Campos obrigatórios');
					return;
				}
				if (pass.length < 6) {
					if (passEl) { passEl.classList.add('is-invalid'); passEl.focus(); }
					if (window.toastr) toastr.warning('A nova senha deve ter pelo menos 6 caracteres.', 'Senha curta');
					return;
				}
				if (pass !== repass) {
					if (repassEl) { repassEl.classList.add('is-invalid'); repassEl.focus(); }
					if (window.toastr) toastr.error('As senhas digitadas não coincidem.', 'Senhas diferentes');
					return;
				}

				if (btn) {
					btn.disabled = true;
					btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Salvando nova senha...</span>';
				}

				var fd = new FormData(formRecover);
				fd.append('ajax', '1');

				fetch('recover.php', {
					method: 'POST',
					body: fd,
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				})
				.then(function (r) { return r.json(); })
				.then(function (data) {
					if (btn) { btn.disabled = false; btn.innerHTML = originalHtml; }
					if (data && data.success) {
						if (window.toastr) toastr.success(data.message || 'Senha redefinida com sucesso!', 'Pronto Saúde');
						setTimeout(function () {
							window.location.href = data.redirect || 'login.php?recovered=1';
						}, 900);
					} else {
						var errMsg = (data && data.message) || 'Erro ao redefinir a senha.';
						if (typeof Swal !== 'undefined') {
							Swal.fire({ icon: 'error', title: 'Não foi possível salvar', text: errMsg, confirmButtonColor: '#0a6b74' });
						} else if (window.toastr) {
							toastr.error(errMsg, 'Atenção');
						}
					}
				})
				.catch(function () {
					if (btn) { btn.disabled = false; btn.innerHTML = originalHtml; }
					if (typeof Swal !== 'undefined') {
						Swal.fire({ icon: 'error', title: 'Falha de comunicação', text: 'Erro na conexão com o servidor.', confirmButtonColor: '#0a6b74' });
					}
				});
			});
		}

		<?php if (!empty($error_message)): ?>
		if (typeof Swal !== 'undefined') {
			Swal.fire({
				icon: 'warning',
				title: 'Link de recuperação',
				text: <?= json_encode($error_message, JSON_UNESCAPED_UNICODE); ?>,
				confirmButtonColor: '#0a6b74'
			});
		} else if (window.toastr) {
			toastr.error(<?= json_encode($error_message, JSON_UNESCAPED_UNICODE); ?>, 'Pronto Saúde');
		}
		<?php endif; ?>

		<?php if (!empty($success_message)): ?>
		if (window.toastr) {
			toastr.success(<?= json_encode($success_message, JSON_UNESCAPED_UNICODE); ?>, 'Pronto Saúde');
		}
		<?php endif; ?>
	})();
	</script>
</body>
</html>
