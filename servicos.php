<?php require_once('header.php'); ?>

<?php
$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);							
foreach ($result as $row) {
	$total_recent_news_home_page = $row['total_recent_news_home_page'];
	$home_title_service          = $row['home_title_service'];
	$home_subtitle_service       = $row['home_subtitle_service'];
	$home_status_service         = $row['home_status_service'];
	$home_title_department       = $row['home_title_department'];
	$home_subtitle_department    = $row['home_subtitle_department'];
	$home_status_department      = $row['home_status_department'];
	$home_title_doctor           = $row['home_title_doctor'];
	$home_subtitle_doctor        = $row['home_subtitle_doctor'];
	$home_status_doctor          = $row['home_status_doctor'];
	$home_title_pricing          = $row['home_title_pricing'];
	$home_subtitle_pricing       = $row['home_subtitle_pricing'];
	$home_status_pricing         = $row['home_status_pricing'];
	$home_title_testimonial      = $row['home_title_testimonial'];
	$home_subtitle_testimonial   = $row['home_subtitle_testimonial'];
	$home_status_testimonial     = $row['home_status_testimonial'];
	$home_title_news             = $row['home_title_news'];
	$home_subtitle_news          = $row['home_subtitle_news'];
	$home_status_news            = $row['home_status_news'];
	$home_title_partner          = $row['home_title_partner'];
	$home_subtitle_partner       = $row['home_subtitle_partner'];
	$home_status_partner         = $row['home_status_partner'];
}
$is_exames_view = (isset($_GET['tipo']) && $_GET['tipo'] === 'exames');
$exames_slugs = ['exames-laboratoriais', 'usg', 'toxicologico', 'dna', 'teste-de-alergia', 'mapa', 'holter', 'eletro-cardiograma', 'contraprova'];
?>

<!-- Banner da Página de Serviços -->
<div class="page-banner" style="background-image: url(<?= BASE_URL; ?>assets/uploads/department-1.png);">
	<div class="overlay"></div>
	<div class="container">
		<div class="row">
			<div class="col-md-12 text-center">
				<div class="banner-text">
					<?php if ($is_exames_view): ?>
						<span class="ps-section-badge mb-2"><i class="fas fa-flask"></i> Exames &amp; Diagnósticos</span>
						<h1 class="mt-2 mb-2">Exames Laboratoriais, Ultrassonografia &amp; Toxicológico</h1>
						<p>Resultados rápidos e precisos com coleta humanizada, exames de imagem com laudo médico e toxicológico para CNH e CLT.</p>
					<?php else: ?>
						<span class="ps-section-badge mb-2"><i class="fa fa-stethoscope"></i> Cuidado Integral</span>
						<h1 class="mt-2 mb-2"><?php echo !empty($home_title_service) ? htmlspecialchars($home_title_service) : 'Nossas Especialidades & Serviços'; ?></h1>
						<p><?php echo !empty($home_subtitle_service) ? htmlspecialchars($home_subtitle_service) : 'Atendimento humanizado, equipamentos de ponta e ampla gama de especialidades médicas para cuidar de você e sua família.'; ?></p>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div>

<?php
$is_admin_servicos_preview = function_exists('pronto_is_admin_logged') && pronto_is_admin_logged();
if ($home_status_service != 1 && $is_admin_servicos_preview && function_exists('pronto_set_admin_preview_notice')) {
	pronto_set_admin_preview_notice('A seção de Serviços está desativada para o público (Modo Preview do Administrador).');
}
if ($home_status_service == 1 || $is_admin_servicos_preview):
?>
<!-- Service Start -->
<section class="ps-foco-services section-servicos" id="servicos" style="padding: 70px 0;">
	<div class="container">
		<div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
			<a href="<?= BASE_URL; ?>servicos.php" class="btn btn-sm rounded-pill px-4 fw-semibold <?= !$is_exames_view ? 'btn-primary' : 'btn-outline-secondary'; ?>">
				<i class="fas fa-stethoscope me-1"></i> Todas as Especialidades &amp; Serviços
			</a>
			<a href="<?= BASE_URL; ?>servicos.php?tipo=exames" class="btn btn-sm rounded-pill px-4 fw-semibold <?= $is_exames_view ? 'btn-primary' : 'btn-outline-secondary'; ?>">
				<i class="fas fa-flask me-1"></i> Exames (Laboratoriais, USG &amp; Toxicológico)
			</a>
		</div>
		<div class="row g-4">
			<?php
			if ($is_exames_view) {
				$placeholders = implode(',', array_fill(0, count($exames_slugs), '?'));
				$statement = $pdo->prepare("SELECT * FROM tbl_service WHERE status = 'Active' AND slug IN ({$placeholders}) ORDER BY CASE slug
					WHEN 'exames-laboratoriais' THEN 1
					WHEN 'usg' THEN 2
					WHEN 'toxicologico' THEN 3
					WHEN 'dna' THEN 4
					WHEN 'teste-de-alergia' THEN 5
					WHEN 'mapa' THEN 6
					WHEN 'holter' THEN 7
					WHEN 'eletro-cardiograma' THEN 8
					WHEN 'contraprova' THEN 9
					ELSE 99 END ASC, id ASC");
				$statement->execute($exames_slugs);
			} else {
				$statement = $pdo->prepare("SELECT * FROM tbl_service WHERE status = 'Active' ORDER BY CASE slug
					WHEN 'toxicologico' THEN 1
					WHEN 'oftalmologia' THEN 2
					WHEN 'teste-de-alergia' THEN 3
					WHEN 'dna' THEN 4
					WHEN 'exames-laboratoriais' THEN 5
					WHEN 'usg' THEN 6
					WHEN 'mapa' THEN 7
					WHEN 'holter' THEN 8
					WHEN 'eletro-cardiograma' THEN 9
					WHEN 'psiquiatria' THEN 10
					WHEN 'fonoaudiologia' THEN 11
					WHEN 'psicologia' THEN 12
					WHEN 'ginecologia' THEN 13
					WHEN 'gastroenterologia' THEN 14
					WHEN 'pediatria' THEN 15
					WHEN 'contraprova' THEN 16
					ELSE 99 END ASC, id ASC");
				$statement->execute();
			}
			$result = $statement->fetchAll(PDO::FETCH_ASSOC);							
			foreach ($result as $row) {
				$link_btn = !empty($row['button_url']) ? $row['button_url'] : BASE_URL . 'service/' . $row['slug'];
				$btn_target = (!empty($row['button_url']) && strpos($row['button_url'], 'http') === 0) ? 'target="_blank" rel="noopener"' : '';
				$btn_label = !empty($row['button_text']) ? $row['button_text'] : 'Agendar Consulta';
				$photo_rel = !empty($row['photo']) ? 'assets/uploads/' . $row['photo'] : '';
				$photo_src = (!empty($photo_rel) && file_exists($photo_rel)) ? BASE_URL . $photo_rel . '?v=' . filemtime($photo_rel) : BASE_URL . 'assets/images/sem-foto.gif';
				$benefits_items = !empty($row['benefits']) ? explode("\n", str_replace("\r", "", $row['benefits'])) : [];
				?>
				<div class="col-lg-4 col-md-6 mb-4">
					<div class="ps-service-card-modern">
						<div class="ps-service-thumb">
							<img src="<?php echo $photo_src; ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" decoding="async">
							<?php if(!empty($row['price'])): 
								$price_raw = trim($row['price']);
								if (stripos($price_raw, 'consul') !== false) {
									$price_label = 'Sob Consulta';
								} elseif (stripos($price_raw, 'a partir') !== false) {
									$price_label = htmlspecialchars($price_raw);
								} else {
									$price_label = 'A partir de R$ ' . htmlspecialchars($price_raw);
								}
							?>
								<span class="ps-service-price-tag"><?php echo $price_label; ?></span>
							<?php endif; ?>
						</div>
						<div class="ps-service-body">
							<h3 class="ps-service-title">
								<a href="<?php echo htmlspecialchars($link_btn); ?>" <?php echo $btn_target; ?>><?php echo htmlspecialchars($row['name']); ?></a>
							</h3>
							<p class="ps-service-desc">
								<?php echo mb_substr(strip_tags($row['short_description']), 0, 140, 'UTF-8') . '...'; ?>
							</p>
							<?php if(!empty($benefits_items)): ?>
								<ul class="ps-service-benefits">
									<?php foreach(array_slice($benefits_items, 0, 3) as $b_item): if(!empty(trim($b_item))): ?>
										<li><i class="fa fa-check-circle"></i> <?php echo htmlspecialchars(trim($b_item)); ?></li>
									<?php endif; endforeach; ?>
								</ul>
							<?php endif; ?>
							<a href="<?php echo htmlspecialchars($link_btn); ?>" <?php echo $btn_target; ?> class="ps-service-action-btn">
								<?php echo htmlspecialchars($btn_label); ?> <i class="fa fa-arrow-right"></i>
							</a>
						</div>
					</div>
				</div>
				<?php
			}
			?>
		</div>
	</div>
</section>
<!-- Service End -->
<?php endif; ?>

<?php require_once('footer.php'); ?>