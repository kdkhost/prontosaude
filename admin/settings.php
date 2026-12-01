<?php
require_once('header.php');

$error_message = '';
$success_message = '';
$success_message2 = '';

// Recupera a aba ativa a partir de POST, GET ou padrão tab_1
$active_tab = $_POST['active_tab'] ?? ($_GET['tab'] ?? 'tab_1');

if (file_exists(__DIR__ . '/../inc/preloader_helper.php')) {
	require_once(__DIR__ . '/../inc/preloader_helper.php');
	if (isset($pdo) && $pdo instanceof PDO) {
		pronto_ensure_preloader_columns($pdo);
	}
}

// Garante a existência da coluna logo_dark em tbl_settings de forma transparente
try {
	$pdo->query("SELECT logo_dark FROM tbl_settings LIMIT 1");
} catch (Exception $e) {
	try {
		$pdo->exec("ALTER TABLE tbl_settings ADD COLUMN logo_dark VARCHAR(255) NULL DEFAULT NULL AFTER logo");
	} catch (Exception $ex) {}
}

// Form 1: Logo Principal (Superfícies Escuras / Oficial)
if(isset($_POST['form1'])) {
	$active_tab = 'tab_1';
	$valid = 1;

	$path = $_FILES['photo_logo']['name'] ?? '';
    $path_tmp = $_FILES['photo_logo']['tmp_name'] ?? '';

    if(empty($path)) {
    	$valid = 0;
        $error_message .= 'Por favor, selecione um arquivo de imagem para a logo principal.<br>';
    } else {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if(!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
            $valid = 0;
            $error_message .= 'Formatos aceitos para logo: JPG, JPEG, PNG, GIF, WEBP ou SVG.<br>';
        }
    }

    if($valid == 1) {
    	// Removendo o arquivo anterior caso não seja o padrão original
    	$statement = $pdo->prepare("SELECT logo FROM tbl_settings WHERE id=1");
    	$statement->execute();
    	$result = $statement->fetchAll(PDO::FETCH_ASSOC);							
    	foreach ($result as $row) {
    		$old_logo = $row['logo'] ?? '';
    		if(!empty($old_logo) && $old_logo !== 'logo.png' && file_exists('../assets/uploads/'.$old_logo)) {
    			@unlink('../assets/uploads/'.$old_logo);
    		}
    	}

    	// Atualizando o arquivo
    	$final_name = 'logo-'.time().'.'.$ext;
        move_uploaded_file($path_tmp, '../assets/uploads/'.$final_name);

        // Atualizando o banco de dados
		$statement = $pdo->prepare("UPDATE tbl_settings SET logo=? WHERE id=1");
		$statement->execute(array($final_name));

        $success_message = 'A Logo Clara oficial foi atualizada com sucesso! Ela já está ativa na barra lateral do painel e nas áreas escuras do portal.';
    }
}

// Form 1 - Dark: Logo Escura (Superfícies Claras / Fundo Branco)
if(isset($_POST['form1_dark'])) {
	$active_tab = 'tab_1';
	$valid = 1;

	$path = $_FILES['photo_logo_dark']['name'] ?? '';
    $path_tmp = $_FILES['photo_logo_dark']['tmp_name'] ?? '';

    if(empty($path)) {
    	$valid = 0;
        $error_message .= 'Por favor, selecione um arquivo de imagem para a logo escura.<br>';
    } else {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if(!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
            $valid = 0;
            $error_message .= 'Formatos aceitos para logo: JPG, JPEG, PNG, GIF, WEBP ou SVG.<br>';
        }
    }

    if($valid == 1) {
    	// Removendo o arquivo anterior caso não seja o padrão original
    	$statement = $pdo->prepare("SELECT logo_dark FROM tbl_settings WHERE id=1");
    	$statement->execute();
    	$result = $statement->fetchAll(PDO::FETCH_ASSOC);							
    	foreach ($result as $row_d) {
    		$old_logo_dark = $row_d['logo_dark'] ?? '';
    		if(!empty($old_logo_dark) && $old_logo_dark !== 'logo-dark.png' && file_exists('../assets/uploads/'.$old_logo_dark)) {
    			@unlink('../assets/uploads/'.$old_logo_dark);
    		}
    	}

    	// Atualizando o arquivo
    	$final_name = 'logo-dark-'.time().'.'.$ext;
        move_uploaded_file($path_tmp, '../assets/uploads/'.$final_name);

        // Atualizando o banco de dados
		$statement = $pdo->prepare("UPDATE tbl_settings SET logo_dark=? WHERE id=1");
		$statement->execute(array($final_name));

        $success_message = 'A Logo Escura oficial foi atualizada com sucesso! Ela já está ativa nas áreas com fundo claro.';
    }
}

// Form 2: Favicon
if(isset($_POST['form2'])) {
	$active_tab = 'tab_2';
	$valid = 1;

	$path = $_FILES['photo_favicon']['name'] ?? '';
    $path_tmp = $_FILES['photo_favicon']['tmp_name'] ?? '';

    if(empty($path)) {
    	$valid = 0;
        $error_message .= 'Por favor, selecione um arquivo de imagem para o favicon.<br>';
    } else {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if(!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico', 'svg'])) {
            $valid = 0;
            $error_message .= 'Formatos aceitos para favicon: ICO, PNG, WEBP, JPG ou SVG.<br>';
        }
    }

    if($valid == 1) {
    	// Removendo a foto existente
    	$statement = $pdo->prepare("SELECT favicon FROM tbl_settings WHERE id=1");
    	$statement->execute();
    	$result = $statement->fetchAll(PDO::FETCH_ASSOC);							
    	foreach ($result as $row) {
    		$old_fav = $row['favicon'];
    		if(!empty($old_fav) && file_exists('../assets/uploads/'.$old_fav)) {
    			@unlink('../assets/uploads/'.$old_fav);
    		}
    	}

    	// Atualizando o arquivo
    	$final_name = 'favicon-'.time().'.'.$ext;
        move_uploaded_file($path_tmp, '../assets/uploads/'.$final_name);

        // Atualizando o banco de dados
		$statement = $pdo->prepare("UPDATE tbl_settings SET favicon=? WHERE id=1");
		$statement->execute(array($final_name));

        $success_message = 'O Favicon do portal foi atualizado com sucesso!';
    }
}

// Form 3: Conteúdo Geral
if(isset($_POST['form3'])) {
	$active_tab = 'tab_3';
	$statement = $pdo->prepare("UPDATE tbl_settings SET footer_about=?, footer_copyright=?, contact_address=?, contact_email=?, contact_phone=?, contact_fax=?, contact_map_iframe=? WHERE id=1");
	$statement->execute(array(
		$_POST['footer_about'] ?? '',
		$_POST['footer_copyright'] ?? '',
		$_POST['contact_address'] ?? '',
		$_POST['contact_email'] ?? '',
		$_POST['contact_phone'] ?? '',
		$_POST['contact_fax'] ?? '',
		$_POST['contact_map_iframe'] ?? ''
	));

	$success_message = 'As informações de conteúdo institucional e localização foram atualizadas com sucesso.';
}

// Form 4: E-mail de Recebimento
if(isset($_POST['form4'])) {
	$active_tab = 'tab_4';
	$statement = $pdo->prepare("UPDATE tbl_settings SET receive_email=?, receive_email_subject=?, receive_email_thank_you_message=? WHERE id=1");
	$statement->execute(array(
		$_POST['receive_email'] ?? '',
		$_POST['receive_email_subject'] ?? '',
		$_POST['receive_email_thank_you_message'] ?? ''
	));

	$success_message = 'As configurações de e-mail e mensagens de contato foram atualizadas com sucesso.';
}

// Form 5: Widgets e Notícias
if(isset($_POST['form5'])) {
	$active_tab = 'tab_5';
	$statement = $pdo->prepare("UPDATE tbl_settings SET total_recent_news_footer=?, total_popular_news_footer=?, total_recent_news_sidebar=?, total_popular_news_sidebar=?, total_recent_news_home_page=? WHERE id=1");
	$statement->execute(array(
		intval($_POST['total_recent_news_footer'] ?? 3),
		intval($_POST['total_popular_news_footer'] ?? 3),
		intval($_POST['total_recent_news_sidebar'] ?? 3),
		intval($_POST['total_popular_news_sidebar'] ?? 3),
		intval($_POST['total_recent_news_home_page'] ?? 3)
	));

	$success_message = 'As quantidades de notícias para rodapé, barra lateral e home foram atualizadas com sucesso.';
}

// Form 6: SEO / Meta Tags & Open Graph
if(isset($_POST['form6'])) {
	$active_tab = 'tab_6';

	// Garante coluna og_image em tbl_settings se ainda não existir
	try {
		$pdo->query("SELECT og_image FROM tbl_settings LIMIT 1");
	} catch (Exception $e) {
		try {
			$pdo->exec("ALTER TABLE tbl_settings ADD COLUMN og_image VARCHAR(255) NULL DEFAULT NULL AFTER meta_description_home");
		} catch (Exception $ex) {}
	}

	$path = $_FILES['og_image_home']['name'] ?? '';
	$path_tmp = $_FILES['og_image_home']['tmp_name'] ?? '';

	if(!empty($path)) {
		$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
		if(in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
			$og_img_name = 'og-home-' . time() . '.' . $ext;
			if(move_uploaded_file($path_tmp, '../assets/uploads/' . $og_img_name)) {
				// Remove imagem antiga se for arquivo gerado e não default
				$st_old = $pdo->query("SELECT og_image FROM tbl_settings WHERE id=1");
				$old_data = $st_old->fetch(PDO::FETCH_ASSOC);
				if(!empty($old_data['og_image']) && file_exists('../assets/uploads/' . $old_data['og_image'])) {
					@unlink('../assets/uploads/' . $old_data['og_image']);
				}
				$st_img = $pdo->prepare("UPDATE tbl_settings SET og_image=? WHERE id=1");
				$st_img->execute([$og_img_name]);
			}
		} else {
			$error_message .= 'Formato inválido para imagem social. Utilize JPG, PNG ou WEBP.<br>';
		}
	}

	$clean_title = trim(strip_tags($_POST['meta_title_home'] ?? ''));
	$clean_keyword = trim(strip_tags($_POST['meta_keyword_home'] ?? ''));
	$clean_desc = trim(strip_tags($_POST['meta_description_home'] ?? ''));
	$clean_desc = preg_replace('/[\r\n\t]+/', ' ', $clean_desc);
	$clean_desc = preg_replace('/\s+/', ' ', $clean_desc);

	$statement = $pdo->prepare("UPDATE tbl_settings SET meta_title_home=?, meta_keyword_home=?, meta_description_home=? WHERE id=1");
	$statement->execute(array(
		$clean_title,
		$clean_keyword,
		$clean_desc
	));

	if(empty($error_message)) {
		$success_message = 'As configurações de SEO, Open Graph e meta tags da página inicial foram salvas com sucesso.';
	}
}

// Form 7: Seções da Home
if(isset($_POST['form7'])) {
	$active_tab = 'tab_7';

	$home_status_service = isset($_POST['home_status_service']) ? 1 : 0;
	$home_status_department = isset($_POST['home_status_department']) ? 1 : 0;
	$home_status_doctor = isset($_POST['home_status_doctor']) ? 1 : 0;
	$home_status_pricing = isset($_POST['home_status_pricing']) ? 1 : 0;
	$home_status_testimonial = isset($_POST['home_status_testimonial']) ? 1 : 0;
	$home_status_news = isset($_POST['home_status_news']) ? 1 : 0;
	$home_status_partner = isset($_POST['home_status_partner']) ? 1 : 0;

	// Hero Box
	$hero_box_status        = isset($_POST['hero_box_status']) ? 1 : 0;
	$hero_box_badge_left    = trim($_POST['hero_box_badge_left'] ?? 'ATENDIMENTO ÁGIL');
	$hero_box_badge_right   = trim($_POST['hero_box_badge_right'] ?? 'Retorno Rápido');
	$hero_box_title         = trim($_POST['hero_box_title'] ?? 'Agendamento em 1 Minuto');
	$hero_box_desc          = trim($_POST['hero_box_desc'] ?? '');
	$hero_box_item1_icon    = trim($_POST['hero_box_item1_icon'] ?? 'fas fa-user-md');
	$hero_box_item1_title   = trim($_POST['hero_box_item1_title'] ?? 'Consultas');
	$hero_box_item1_subtitle= trim($_POST['hero_box_item1_subtitle'] ?? 'Diversas Áreas');
	$hero_box_item1_url     = trim($_POST['hero_box_item1_url'] ?? 'servicos.php');
	$hero_box_item2_icon    = trim($_POST['hero_box_item2_icon'] ?? 'fas fa-flask');
	$hero_box_item2_title   = trim($_POST['hero_box_item2_title'] ?? 'Exames');
	$hero_box_item2_subtitle= trim($_POST['hero_box_item2_subtitle'] ?? 'Laudos Precisos');
	$hero_box_item2_url     = trim($_POST['hero_box_item2_url'] ?? 'servicos.php');
	$hero_box_item3_icon    = trim($_POST['hero_box_item3_icon'] ?? 'fas fa-tooth');
	$hero_box_item3_title   = trim($_POST['hero_box_item3_title'] ?? 'Odontologia');
	$hero_box_item3_subtitle= trim($_POST['hero_box_item3_subtitle'] ?? 'Tratamento Dental');
	$hero_box_item3_url     = trim($_POST['hero_box_item3_url'] ?? 'odontologia.php');
	$hero_box_item4_icon    = trim($_POST['hero_box_item4_icon'] ?? 'fas fa-id-card');
	$hero_box_item4_title   = trim($_POST['hero_box_item4_title'] ?? 'Fidelidade');
	$hero_box_item4_subtitle= trim($_POST['hero_box_item4_subtitle'] ?? 'Até 50% Desconto');
	$hero_box_item4_url     = trim($_POST['hero_box_item4_url'] ?? 'fidelidade.php');
	$hero_box_btn_text      = trim($_POST['hero_box_btn_text'] ?? 'CONHEÇA O CARTÃO FIDELIDADE');
	$hero_box_btn_url       = trim($_POST['hero_box_btn_url'] ?? 'fidelidade.php');

	// Diferenciais Clínicos & Saúde Preventiva
	$home_risco_status           = isset($_POST['home_risco_status']) ? 1 : 0;
	$home_risco_badge            = trim($_POST['home_risco_badge'] ?? 'Saúde Preventiva & Cuidado Integrado');
	$home_risco_title            = trim($_POST['home_risco_title'] ?? 'O cuidado com sua saúde não pode esperar');
	$home_risco_subtitle         = trim($_POST['home_risco_subtitle'] ?? '');
	$home_risco_item1_icon       = trim($_POST['home_risco_item1_icon'] ?? 'fas fa-stethoscope');
	$home_risco_item1_title      = trim($_POST['home_risco_item1_title'] ?? 'Diagnóstico Ágil e Preciso');
	$home_risco_item1_desc       = trim($_POST['home_risco_item1_desc'] ?? '');
	$home_risco_item1_highlight  = trim($_POST['home_risco_item1_highlight'] ?? 'Laudos rápidos e confiáveis.');
	$home_risco_item2_icon       = trim($_POST['home_risco_item2_icon'] ?? 'fas fa-user-doctor');
	$home_risco_item2_title      = trim($_POST['home_risco_item2_title'] ?? 'Corpo Clínico Humanizado');
	$home_risco_item2_desc       = trim($_POST['home_risco_item2_desc'] ?? '');
	$home_risco_item2_highlight  = trim($_POST['home_risco_item2_highlight'] ?? 'Atendimento com hora marcada.');
	$home_risco_item3_icon       = trim($_POST['home_risco_item3_icon'] ?? 'fas fa-wallet');
	$home_risco_item3_title      = trim($_POST['home_risco_item3_title'] ?? 'Economia Sem Carências');
	$home_risco_item3_desc       = trim($_POST['home_risco_item3_desc'] ?? '');
	$home_risco_item3_highlight  = trim($_POST['home_risco_item3_highlight'] ?? 'Descontos reais de até 50%.');

	// Quem Somos & Autoridade Médica / Centro Médico Moderno
	$home_about_status          = isset($_POST['home_about_status']) ? 1 : 0;
	$home_about_badge           = trim($_POST['home_about_badge'] ?? 'Centro Médico Moderno');
	$home_about_title           = trim($_POST['home_about_title'] ?? 'Referência em Cuidados Médicos e Odontológicos');
	$home_about_desc            = trim($_POST['home_about_desc'] ?? '');
	$home_about_stat1_icon      = trim($_POST['home_about_stat1_icon'] ?? 'fas fa-user-md');
	$home_about_stat1_val       = trim($_POST['home_about_stat1_val'] ?? '+15 Áreas');
	$home_about_stat1_lbl       = trim($_POST['home_about_stat1_lbl'] ?? 'Especialidades Médicas');
	$home_about_stat2_icon      = trim($_POST['home_about_stat2_icon'] ?? 'fas fa-hospital-user');
	$home_about_stat2_val       = trim($_POST['home_about_stat2_val'] ?? '+10.000');
	$home_about_stat2_lbl       = trim($_POST['home_about_stat2_lbl'] ?? 'Pacientes Atendidos');
	$home_about_stat3_icon      = trim($_POST['home_about_stat3_icon'] ?? 'fas fa-star');
	$home_about_stat3_val       = trim($_POST['home_about_stat3_val'] ?? '98.6%');
	$home_about_stat3_lbl       = trim($_POST['home_about_stat3_lbl'] ?? 'Satisfação Comprovada');
	$home_about_stat4_icon      = trim($_POST['home_about_stat4_icon'] ?? 'fas fa-file-medical');
	$home_about_stat4_val       = trim($_POST['home_about_stat4_val'] ?? '100%');
	$home_about_stat4_lbl       = trim($_POST['home_about_stat4_lbl'] ?? 'Laudos Digitais Ágeis');
	$home_about_card_icon       = trim($_POST['home_about_card_icon'] ?? 'fas fa-clinic-medical');
	$home_about_card_title      = trim($_POST['home_about_card_title'] ?? 'Centro Integrado Pronto Saúde');
	$home_about_card_subtitle   = trim($_POST['home_about_card_subtitle'] ?? 'Gardênia Azul • Jacarepaguá • RJ');
	$home_about_card_item1      = trim($_POST['home_about_card_item1'] ?? '');
	$home_about_card_item2      = trim($_POST['home_about_card_item2'] ?? '');
	$home_about_card_item3      = trim($_POST['home_about_card_item3'] ?? '');
	$home_about_card_item4      = trim($_POST['home_about_card_item4'] ?? '');
	$home_about_btn1_text       = trim($_POST['home_about_btn1_text'] ?? 'Conheça Nossa História');
	$home_about_btn1_url        = trim($_POST['home_about_btn1_url'] ?? 'page/sobre');
	$home_about_btn2_text       = trim($_POST['home_about_btn2_text'] ?? 'Falar com Atendente');
	$home_about_btn2_url        = trim($_POST['home_about_btn2_url'] ?? '');

	$statement = $pdo->prepare("UPDATE tbl_settings SET 
	                           home_title_service=?, 
	                           home_subtitle_service=?,
	                           home_status_service=?, 
	                           home_title_department=?,
	                           home_subtitle_department=?,
	                           home_status_department=?, 
	                           home_title_doctor=?,
	                           home_subtitle_doctor=?,
	                           home_status_doctor=?, 
	                           home_title_pricing=?,
	                           home_subtitle_pricing=?,
	                           home_status_pricing=?, 
	                           home_title_testimonial=?,
	                           home_subtitle_testimonial=?,
	                           home_status_testimonial=?, 
	                           home_title_news=?,
	                           home_subtitle_news=?,
	                           home_status_news=?, 
	                           home_title_partner=?,
	                           home_subtitle_partner=?,
	                           home_status_partner=?,
	                           hero_box_status=?,
	                           hero_box_badge_left=?,
	                           hero_box_badge_right=?,
	                           hero_box_title=?,
	                           hero_box_desc=?,
	                           hero_box_item1_icon=?,
	                           hero_box_item1_title=?,
	                           hero_box_item1_subtitle=?,
	                           hero_box_item1_url=?,
	                           hero_box_item2_icon=?,
	                           hero_box_item2_title=?,
	                           hero_box_item2_subtitle=?,
	                           hero_box_item2_url=?,
	                           hero_box_item3_icon=?,
	                           hero_box_item3_title=?,
	                           hero_box_item3_subtitle=?,
	                           hero_box_item3_url=?,
	                           hero_box_item4_icon=?,
	                           hero_box_item4_title=?,
	                           hero_box_item4_subtitle=?,
	                           hero_box_item4_url=?,
	                           hero_box_btn_text=?,
	                           hero_box_btn_url=?,
	                           home_risco_status=?,
	                           home_risco_badge=?,
	                           home_risco_title=?,
	                           home_risco_subtitle=?,
	                           home_risco_item1_icon=?,
	                           home_risco_item1_title=?,
	                           home_risco_item1_desc=?,
	                           home_risco_item1_highlight=?,
	                           home_risco_item2_icon=?,
	                           home_risco_item2_title=?,
	                           home_risco_item2_desc=?,
	                           home_risco_item2_highlight=?,
	                           home_risco_item3_icon=?,
	                           home_risco_item3_title=?,
	                           home_risco_item3_desc=?,
	                           home_risco_item3_highlight=?,
	                           home_about_status=?,
	                           home_about_badge=?,
	                           home_about_title=?,
	                           home_about_desc=?,
	                           home_about_stat1_icon=?,
	                           home_about_stat1_val=?,
	                           home_about_stat1_lbl=?,
	                           home_about_stat2_icon=?,
	                           home_about_stat2_val=?,
	                           home_about_stat2_lbl=?,
	                           home_about_stat3_icon=?,
	                           home_about_stat3_val=?,
	                           home_about_stat3_lbl=?,
	                           home_about_stat4_icon=?,
	                           home_about_stat4_val=?,
	                           home_about_stat4_lbl=?,
	                           home_about_card_icon=?,
	                           home_about_card_title=?,
	                           home_about_card_subtitle=?,
	                           home_about_card_item1=?,
	                           home_about_card_item2=?,
	                           home_about_card_item3=?,
	                           home_about_card_item4=?,
	                           home_about_btn1_text=?,
	                           home_about_btn1_url=?,
	                           home_about_btn2_text=?,
	                           home_about_btn2_url=?
	                           WHERE id=1");
	$statement->execute(array(
		$_POST['home_title_service'] ?? '',
		$_POST['home_subtitle_service'] ?? '',
		$home_status_service,
		$_POST['home_title_department'] ?? '',
		$_POST['home_subtitle_department'] ?? '',
		$home_status_department,
		$_POST['home_title_doctor'] ?? '',
		$_POST['home_subtitle_doctor'] ?? '',
		$home_status_doctor,
		$_POST['home_title_pricing'] ?? '',
		$_POST['home_subtitle_pricing'] ?? '',
		$home_status_pricing,
		$_POST['home_title_testimonial'] ?? '',
		$_POST['home_subtitle_testimonial'] ?? '',
		$home_status_testimonial,
		$_POST['home_title_news'] ?? '',
		$_POST['home_subtitle_news'] ?? '',
		$home_status_news,
		$_POST['home_title_partner'] ?? '',
		$_POST['home_subtitle_partner'] ?? '',
		$home_status_partner,
		$hero_box_status,
		$hero_box_badge_left,
		$hero_box_badge_right,
		$hero_box_title,
		$hero_box_desc,
		$hero_box_item1_icon,
		$hero_box_item1_title,
		$hero_box_item1_subtitle,
		$hero_box_item1_url,
		$hero_box_item2_icon,
		$hero_box_item2_title,
		$hero_box_item2_subtitle,
		$hero_box_item2_url,
		$hero_box_item3_icon,
		$hero_box_item3_title,
		$hero_box_item3_subtitle,
		$hero_box_item3_url,
		$hero_box_item4_icon,
		$hero_box_item4_title,
		$hero_box_item4_subtitle,
		$hero_box_item4_url,
		$hero_box_btn_text,
		$hero_box_btn_url,
		$home_risco_status,
		$home_risco_badge,
		$home_risco_title,
		$home_risco_subtitle,
		$home_risco_item1_icon,
		$home_risco_item1_title,
		$home_risco_item1_desc,
		$home_risco_item1_highlight,
		$home_risco_item2_icon,
		$home_risco_item2_title,
		$home_risco_item2_desc,
		$home_risco_item2_highlight,
		$home_risco_item3_icon,
		$home_risco_item3_title,
		$home_risco_item3_desc,
		$home_risco_item3_highlight,
		$home_about_status,
		$home_about_badge,
		$home_about_title,
		$home_about_desc,
		$home_about_stat1_icon,
		$home_about_stat1_val,
		$home_about_stat1_lbl,
		$home_about_stat2_icon,
		$home_about_stat2_val,
		$home_about_stat2_lbl,
		$home_about_stat3_icon,
		$home_about_stat3_val,
		$home_about_stat3_lbl,
		$home_about_stat4_icon,
		$home_about_stat4_val,
		$home_about_stat4_lbl,
		$home_about_card_icon,
		$home_about_card_title,
		$home_about_card_subtitle,
		$home_about_card_item1,
		$home_about_card_item2,
		$home_about_card_item3,
		$home_about_card_item4,
		$home_about_btn1_text,
		$home_about_btn1_url,
		$home_about_btn2_text,
		$home_about_btn2_url
	));

	$success_message = 'As configurações de todas as seções da página inicial (Hero, Diferenciais Clínicos, Quem Somos e Serviços) foram atualizadas com sucesso!';

	if ((!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || !empty($_POST['is_ajax'])) {
		while (ob_get_level()) {
			ob_end_clean();
		}
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode([
			'status' => 'success',
			'message' => $success_message
		], JSON_UNESCAPED_UNICODE);
		exit;
	}
}

// Form 8: Cor & Tema do Portal Público
if(isset($_POST['form8'])) {
	$active_tab = 'tab_8';
	$frontend_dark_mode_status = isset($_POST['frontend_dark_mode_status']) ? 1 : 0;
	$color_val = $_POST['color'] ?? '0a6b74';

	$statement = $pdo->prepare("UPDATE tbl_settings SET color=?, frontend_dark_mode_status=? WHERE id=1");
	$statement->execute(array($color_val, $frontend_dark_mode_status));

	$success_message = 'A cor principal e o status do tema dark/light do site público foram atualizados com sucesso.';
}

// Preloader (Site Público & Painel Admin - Tradicional e AJAX)
if (isset($_POST['BtnPreloader']) || isset($_POST['save_preloader_ajax'])) {
	$active_tab = 'tab_9';
	$is_pl_ajax = (($_POST['is_ajax'] ?? '') === '1' || isset($_POST['save_preloader_ajax']));

	$raw_pl = [
		'preloader'              => isset($_POST['preloader']) ? (int)$_POST['preloader'] : 0,
		'preloader_admin'        => isset($_POST['preloader_admin']) ? (int)$_POST['preloader_admin'] : 0,
		'preloader_style'        => trim((string)($_POST['preloader_style'] ?? 'hospital_pulse')),
		'preloader_theme'        => trim((string)($_POST['preloader_theme'] ?? 'auto')),
		'preloader_accent_color' => trim((string)($_POST['preloader_accent_color'] ?? '#0a6b74')),
		'preloader_title'        => mb_substr(trim((string)($_POST['preloader_title'] ?? 'Pronto Saúde')), 0, 80, 'UTF-8'),
		'preloader_subtitle'     => mb_substr(trim((string)($_POST['preloader_subtitle'] ?? '')), 0, 150, 'UTF-8'),
		'preloader_show_text'    => isset($_POST['preloader_show_text']) ? 1 : 0,
		'preloader_speed'        => trim((string)($_POST['preloader_speed'] ?? 'normal')),
		'preloader_timeout_ms'   => (int)($_POST['preloader_timeout_ms'] ?? 350),
	];

	$pl_norm = function_exists('pronto_normalize_preloader_config')
		? pronto_normalize_preloader_config($raw_pl)
		: $raw_pl;

	$preloader = $pl_norm['preloader'] ? 1 : 0;
	$pl_admin  = $pl_norm['preloader_admin'] ? 1 : 0;

	try {
		$update = $pdo->prepare("UPDATE tbl_settings SET
			preloader = ?,
			preloader_admin = ?,
			preloader_style = ?,
			preloader_theme = ?,
			preloader_accent_color = ?,
			preloader_title = ?,
			preloader_subtitle = ?,
			preloader_show_text = ?,
			preloader_speed = ?,
			preloader_timeout_ms = ?
			WHERE id = 1");
		$update->execute([
			$preloader,
			$pl_admin,
			$pl_norm['preloader_style'],
			$pl_norm['preloader_theme'],
			$pl_norm['preloader_accent_color'],
			$pl_norm['preloader_title'],
			$pl_norm['preloader_subtitle'],
			$pl_norm['preloader_show_text'],
			$pl_norm['preloader_speed'],
			$pl_norm['preloader_timeout_ms'],
		]);

		$msg = 'Configurações do Preloader atualizadas com sucesso.';
		if ($preloader === 1 && $pl_admin === 1) {
			$msg = 'Preloader personalizado ativado para o Site Público e para o Painel Admin.';
		} elseif ($preloader === 1 && $pl_admin === 0) {
			$msg = 'Preloader atualizado e ativo no Site Público (desativado no Painel Admin).';
		} elseif ($preloader === 0 && $pl_admin === 1) {
			$msg = 'Preloader atualizado e ativo apenas no Painel Admin.';
		} else {
			$msg = 'Preloader desativado tanto no Site Público quanto no Painel Admin.';
		}

		if ($is_pl_ajax) {
			while (ob_get_level() > 0) { ob_end_clean(); }
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(['status' => 'success', 'message' => $msg, 'config' => $pl_norm], JSON_UNESCAPED_UNICODE);
			exit;
		}
		if ($preloader == 1 || $pl_admin == 1) {
			$success_message = $msg;
		} else {
			$success_message2 = $msg;
		}
	} catch (Exception $e) {
		if ($is_pl_ajax) {
			while (ob_get_level() > 0) { ob_end_clean(); }
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(['status' => 'error', 'message' => 'Erro ao salvar configurações do preloader: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
			exit;
		}
		$error_message .= 'Erro ao salvar configurações do preloader: ' . htmlspecialchars($e->getMessage()) . '<br>';
	}
}

// Form reCAPTCHA
if(isset($_POST['form_recaptcha'])) {
	$active_tab = 'tab_10';
	$recaptcha_status = isset($_POST['recaptcha_status']) ? 1 : 0;
	$recaptcha_site_key = trim($_POST['recaptcha_site_key'] ?? '');
	$recaptcha_secret_key = trim($_POST['recaptcha_secret_key'] ?? '');

	$statement = $pdo->prepare("UPDATE tbl_settings SET recaptcha_status=?, recaptcha_site_key=?, recaptcha_secret_key=? WHERE id=1");
	$statement->execute(array($recaptcha_status, $recaptcha_site_key, $recaptcha_secret_key));

	$success_message = 'As credenciais e configurações do Google reCAPTCHA foram atualizadas com sucesso.';
}

// Carrega os dados mais recentes do banco
$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
$statement->execute();
$row = $statement->fetch(PDO::FETCH_ASSOC) ?: [];

$logo                            = $row['logo'] ?? '';
$logo_dark                       = $row['logo_dark'] ?? '';
if(empty($logo_dark) && file_exists('../assets/uploads/logo-dark.png')) {
    $logo_dark = 'logo-dark.png';
}
$favicon                         = $row['favicon'] ?? '';
$footer_about                    = $row['footer_about'] ?? '';
$footer_copyright                = $row['footer_copyright'] ?? '';
$contact_address                 = $row['contact_address'] ?? '';
$contact_email                   = $row['contact_email'] ?? '';
$contact_phone                   = $row['contact_phone'] ?? '';
$contact_fax                     = $row['contact_fax'] ?? '';
$contact_map_iframe              = $row['contact_map_iframe'] ?? '';
$receive_email                   = $row['receive_email'] ?? '';
$receive_email_subject           = $row['receive_email_subject'] ?? '';
$receive_email_thank_you_message = $row['receive_email_thank_you_message'] ?? '';
$total_recent_news_footer        = $row['total_recent_news_footer'] ?? 3;
$total_popular_news_footer       = $row['total_popular_news_footer'] ?? 3;
$total_recent_news_sidebar       = $row['total_recent_news_sidebar'] ?? 3;
$total_popular_news_sidebar      = $row['total_popular_news_sidebar'] ?? 3;
$total_recent_news_home_page     = $row['total_recent_news_home_page'] ?? 3;
$meta_title_home                 = $row['meta_title_home'] ?? '';
$meta_keyword_home               = $row['meta_keyword_home'] ?? '';
$meta_description_home           = $row['meta_description_home'] ?? '';
$og_image_home                   = $row['og_image'] ?? '';
$home_title_service              = $row['home_title_service'] ?? '';
$home_subtitle_service           = $row['home_subtitle_service'] ?? '';
$home_status_service             = $row['home_status_service'] ?? 0;
$home_title_department           = $row['home_title_department'] ?? '';
$home_subtitle_department        = $row['home_subtitle_department'] ?? '';
$home_status_department          = $row['home_status_department'] ?? 0;
$home_title_doctor               = $row['home_title_doctor'] ?? '';
$home_subtitle_doctor            = $row['home_subtitle_doctor'] ?? '';
$home_status_doctor              = $row['home_status_doctor'] ?? 0;
$home_title_pricing              = $row['home_title_pricing'] ?? '';
$home_subtitle_pricing           = $row['home_subtitle_pricing'] ?? '';
$home_status_pricing             = $row['home_status_pricing'] ?? 0;
$home_title_testimonial          = $row['home_title_testimonial'] ?? '';
$home_subtitle_testimonial       = $row['home_subtitle_testimonial'] ?? '';
$home_status_testimonial         = $row['home_status_testimonial'] ?? 0;
$home_title_news                 = $row['home_title_news'] ?? '';
$home_subtitle_news              = $row['home_subtitle_news'] ?? '';
$home_status_news                = $row['home_status_news'] ?? 0;
$home_title_partner              = $row['home_title_partner'] ?? '';
$home_subtitle_partner           = $row['home_subtitle_partner'] ?? '';
$home_status_partner             = $row['home_status_partner'] ?? 0;
$hero_box_status                = intval($row['hero_box_status'] ?? 1);
$hero_box_badge_left            = $row['hero_box_badge_left'] ?? 'ATENDIMENTO ÁGIL';
$hero_box_badge_right           = $row['hero_box_badge_right'] ?? 'Retorno Rápido';
$hero_box_title                 = $row['hero_box_title'] ?? 'Agendamento em 1 Minuto';
$hero_box_desc                  = $row['hero_box_desc'] ?? 'Escolha o serviço desejado e fale diretamente com a nossa recepção:';
$hero_box_item1_icon            = $row['hero_box_item1_icon'] ?? 'fas fa-user-md';
$hero_box_item1_title           = $row['hero_box_item1_title'] ?? 'Consultas';
$hero_box_item1_subtitle        = $row['hero_box_item1_subtitle'] ?? 'Diversas Áreas';
$hero_box_item1_url             = $row['hero_box_item1_url'] ?? 'servicos.php';
$hero_box_item2_icon            = $row['hero_box_item2_icon'] ?? 'fas fa-flask';
$hero_box_item2_title           = $row['hero_box_item2_title'] ?? 'Exames';
$hero_box_item2_subtitle        = $row['hero_box_item2_subtitle'] ?? 'Laudos Precisos';
$hero_box_item2_url             = $row['hero_box_item2_url'] ?? 'servicos.php';
$hero_box_item3_icon            = $row['hero_box_item3_icon'] ?? 'fas fa-tooth';
$hero_box_item3_title           = $row['hero_box_item3_title'] ?? 'Odontologia';
$hero_box_item3_subtitle        = $row['hero_box_item3_subtitle'] ?? 'Tratamento Dental';
$hero_box_item3_url             = $row['hero_box_item3_url'] ?? 'odontologia.php';
$hero_box_item4_icon            = $row['hero_box_item4_icon'] ?? 'fas fa-id-card';
$hero_box_item4_title           = $row['hero_box_item4_title'] ?? 'Fidelidade';
$hero_box_item4_subtitle        = $row['hero_box_item4_subtitle'] ?? 'Até 50% Desconto';
$hero_box_item4_url             = $row['hero_box_item4_url'] ?? 'fidelidade.php';
$hero_box_btn_text              = $row['hero_box_btn_text'] ?? 'CONHEÇA O CARTÃO FIDELIDADE';
$hero_box_btn_url               = $row['hero_box_btn_url'] ?? 'fidelidade.php';

// Diferenciais Clínicos & Saúde Preventiva
$home_risco_status           = intval($row['home_risco_status'] ?? 1);
$home_risco_badge            = $row['home_risco_badge'] ?? 'Saúde Preventiva & Cuidado Integrado';
$home_risco_title            = $row['home_risco_title'] ?? 'O cuidado com sua saúde não pode esperar';
$home_risco_subtitle         = $row['home_risco_subtitle'] ?? 'Prevenção e diagnóstico precoce garantem longevidade e bem-estar para você e sua família.';
$home_risco_item1_icon       = $row['home_risco_item1_icon'] ?? 'fas fa-stethoscope';
$home_risco_item1_title      = $row['home_risco_item1_title'] ?? 'Diagnóstico Ágil e Preciso';
$home_risco_item1_desc       = $row['home_risco_item1_desc'] ?? 'Consultas especializadas e exames no mesmo endereço, sem perda de tempo e com tecnologia digital integrada.';
$home_risco_item1_highlight  = $row['home_risco_item1_highlight'] ?? 'Laudos rápidos e confiáveis.';
$home_risco_item2_icon       = $row['home_risco_item2_icon'] ?? 'fas fa-user-doctor';
$home_risco_item2_title      = $row['home_risco_item2_title'] ?? 'Corpo Clínico Humanizado';
$home_risco_item2_desc       = $row['home_risco_item2_desc'] ?? 'Médicos especialistas dedicados a ouvir com empatia e construir um plano terapêutico individualizado.';
$home_risco_item2_highlight  = $row['home_risco_item2_highlight'] ?? 'Atendimento com hora marcada.';
$home_risco_item3_icon       = $row['home_risco_item3_icon'] ?? 'fas fa-wallet';
$home_risco_item3_title      = $row['home_risco_item3_title'] ?? 'Economia Sem Carências';
$home_risco_item3_desc       = $row['home_risco_item3_desc'] ?? 'Acesso a saúde de alta qualidade sem as mensalidades exorbitantes e sem as carências dos planos tradicionais.';
$home_risco_item3_highlight  = $row['home_risco_item3_highlight'] ?? 'Descontos reais de até 50%.';

// Quem Somos & Autoridade Médica / Centro Médico Moderno
$home_about_status          = intval($row['home_about_status'] ?? 1);
$home_about_badge           = $row['home_about_badge'] ?? 'Centro Médico Moderno';
$home_about_title           = $row['home_about_title'] ?? 'Referência em Cuidados Médicos e Odontológicos';
$home_about_desc            = $row['home_about_desc'] ?? 'A Pronto Saúde nasceu com o propósito de aproximar a excelência médica da comunidade. Contamos com consultórios modernos, equipamentos de alta tecnologia e laboratório próprio de análises clínicas para oferecer atendimento completo e humanizado em um único local.';
$home_about_stat1_icon      = $row['home_about_stat1_icon'] ?? 'fas fa-user-md';
$home_about_stat1_val       = $row['home_about_stat1_val'] ?? '+15 Áreas';
$home_about_stat1_lbl       = $row['home_about_stat1_lbl'] ?? 'Especialidades Médicas';
$home_about_stat2_icon      = $row['home_about_stat2_icon'] ?? 'fas fa-hospital-user';
$home_about_stat2_val       = $row['home_about_stat2_val'] ?? '+10.000';
$home_about_stat2_lbl       = $row['home_about_stat2_lbl'] ?? 'Pacientes Atendidos';
$home_about_stat3_icon      = $row['home_about_stat3_icon'] ?? 'fas fa-star';
$home_about_stat3_val       = $row['home_about_stat3_val'] ?? '98.6%';
$home_about_stat3_lbl       = $row['home_about_stat3_lbl'] ?? 'Satisfação Comprovada';
$home_about_stat4_icon      = $row['home_about_stat4_icon'] ?? 'fas fa-file-medical';
$home_about_stat4_val       = $row['home_about_stat4_val'] ?? '100%';
$home_about_stat4_lbl       = $row['home_about_stat4_lbl'] ?? 'Laudos Digitais Ágeis';
$home_about_card_icon       = $row['home_about_card_icon'] ?? 'fas fa-clinic-medical';
$home_about_card_title      = $row['home_about_card_title'] ?? 'Centro Integrado Pronto Saúde';
$home_about_card_subtitle   = $row['home_about_card_subtitle'] ?? 'Gardênia Azul • Jacarepaguá • RJ';
$home_about_card_item1      = $row['home_about_card_item1'] ?? 'Consultórios médicos climatizados, acessíveis e confortáveis';
$home_about_card_item2      = $row['home_about_card_item2'] ?? 'Laboratório de análises clínicas com coleta humanizada';
$home_about_card_item3      = $row['home_about_card_item3'] ?? 'Odontologia moderna com raio-x e procedimentos integrados';
$home_about_card_item4      = $row['home_about_card_item4'] ?? 'Agendamento ágil pelo WhatsApp em menos de 1 minuto';
$home_about_btn1_text       = $row['home_about_btn1_text'] ?? 'Conheça Nossa História';
$home_about_btn1_url        = $row['home_about_btn1_url'] ?? 'page/sobre';
$home_about_btn2_text       = $row['home_about_btn2_text'] ?? 'Falar com Atendente';
$home_about_btn2_url        = $row['home_about_btn2_url'] ?? '';

$color                           = $row['color'] ?? '0a6b74';
$pl_cfg                          = function_exists('pronto_normalize_preloader_config') ? pronto_normalize_preloader_config($row) : [];
$preloader                       = $pl_cfg['preloader'] ?? ($row['preloader'] ?? 0);
$preloader_admin                 = $pl_cfg['preloader_admin'] ?? 0;
$preloader_style                 = $pl_cfg['preloader_style'] ?? 'hospital_pulse';
$preloader_theme                 = $pl_cfg['preloader_theme'] ?? 'auto';
$preloader_accent_color          = $pl_cfg['preloader_accent_color'] ?? '#0a6b74';
$preloader_title                 = $pl_cfg['preloader_title'] ?? 'Pronto Saúde';
$preloader_subtitle              = $pl_cfg['preloader_subtitle'] ?? 'Cuidando de você com excelência...';
$preloader_show_text             = $pl_cfg['preloader_show_text'] ?? 1;
$preloader_speed                 = $pl_cfg['preloader_speed'] ?? 'normal';
$preloader_timeout_ms            = $pl_cfg['preloader_timeout_ms'] ?? 350;
$frontend_dark_mode_status       = intval($row['frontend_dark_mode_status'] ?? 1);
$recaptcha_status                = $row['recaptcha_status'] ?? 0;
$recaptcha_site_key              = $row['recaptcha_site_key'] ?? '';
$recaptcha_secret_key            = $row['recaptcha_secret_key'] ?? '';
?>

<!-- Cabeçalho da Página com Breadcrumb Moderno -->
<div class="app-content-header">
	<div class="container-fluid">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
			<div>
				<h3 class="mb-1 fw-bold text-body">
					<i class="bi bi-gear-wide-connected text-primary me-2"></i>Configurações do Sistema
				</h3>
				<ol class="breadcrumb mb-0 small">
					<li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><i class="bi bi-house-door"></i> Início</a></li>
					<li class="breadcrumb-item active" aria-current="page">Configurações</li>
				</ol>
			</div>
			<div class="d-flex align-items-center gap-2">
				<a href="<?= BASE_URL; ?>" target="_blank" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm px-3">
					<i class="bi bi-globe"></i> Ver Portal
				</a>
			</div>
		</div>
	</div>
</div>

<div class="app-content">
	<div class="container-fluid">

		<!-- Feedback e Alertas Modernos -->
		<?php if(!empty($error_message)): ?>
		<div class="callout callout-danger shadow-sm mb-4">
			<div class="d-flex align-items-center">
				<i class="bi bi-exclamation-triangle-fill text-danger fs-4 me-3"></i>
				<div><?= $error_message; ?></div>
			</div>
		</div>
		<?php endif; ?>

		<?php if(!empty($success_message)): ?>
		<div class="callout callout-success shadow-sm mb-4">
			<div class="d-flex align-items-center">
				<i class="bi bi-check-circle-fill text-success fs-4 me-3"></i>
				<div><?= $success_message; ?></div>
			</div>
		</div>
		<?php endif; ?>

		<?php if(!empty($success_message2)): ?>
		<div class="callout callout-warning shadow-sm mb-4">
			<div class="d-flex align-items-center">
				<i class="bi bi-exclamation-circle-fill text-warning fs-4 me-3"></i>
				<div><?= $success_message2; ?></div>
			</div>
		</div>
		<?php endif; ?>

		<!-- Card Principal com Abas no Padrão Oficial AdminLTE 4 -->
		<div class="card card-primary card-outline card-outline-tabs shadow-sm mb-4">
			
			<!-- Cabeçalho das Abas com Barra de Navegação Horizontal Scrollable -->
			<div class="card-header p-0 border-bottom">
				<ul class="nav nav-tabs ps-tabs-scrollable" id="settingsTabs" role="tablist">
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_1') ? 'active' : ''; ?>" id="tab1-btn" data-bs-toggle="tab" data-bs-target="#tab_1" href="#tab_1" role="tab" aria-controls="tab_1" aria-selected="<?= ($active_tab == 'tab_1') ? 'true' : 'false'; ?>">
							<i class="bi bi-image me-1"></i> Logo
						</a>
					</li>
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_2') ? 'active' : ''; ?>" id="tab2-btn" data-bs-toggle="tab" data-bs-target="#tab_2" href="#tab_2" role="tab" aria-controls="tab_2" aria-selected="<?= ($active_tab == 'tab_2') ? 'true' : 'false'; ?>">
							<i class="bi bi-star me-1"></i> Favicon
						</a>
					</li>
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_3') ? 'active' : ''; ?>" id="tab3-btn" data-bs-toggle="tab" data-bs-target="#tab_3" href="#tab_3" role="tab" aria-controls="tab_3" aria-selected="<?= ($active_tab == 'tab_3') ? 'true' : 'false'; ?>">
							<i class="bi bi-sliders me-1"></i> Conteúdo Geral
						</a>
					</li>
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_4') ? 'active' : ''; ?>" id="tab4-btn" data-bs-toggle="tab" data-bs-target="#tab_4" href="#tab_4" role="tab" aria-controls="tab_4" aria-selected="<?= ($active_tab == 'tab_4') ? 'true' : 'false'; ?>">
							<i class="bi bi-envelope me-1"></i> Contato & E-mail
						</a>
					</li>
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_5') ? 'active' : ''; ?>" id="tab5-btn" data-bs-toggle="tab" data-bs-target="#tab_5" href="#tab_5" role="tab" aria-controls="tab_5" aria-selected="<?= ($active_tab == 'tab_5') ? 'true' : 'false'; ?>">
							<i class="bi bi-newspaper me-1"></i> Notícias
						</a>
					</li>
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_6') ? 'active' : ''; ?>" id="tab6-btn" data-bs-toggle="tab" data-bs-target="#tab_6" href="#tab_6" role="tab" aria-controls="tab_6" aria-selected="<?= ($active_tab == 'tab_6') ? 'true' : 'false'; ?>">
							<i class="bi bi-search me-1"></i> SEO / Meta Tags
						</a>
					</li>
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_7') ? 'active' : ''; ?>" id="tab7-btn" data-bs-toggle="tab" data-bs-target="#tab_7" href="#tab_7" role="tab" aria-controls="tab_7" aria-selected="<?= ($active_tab == 'tab_7') ? 'true' : 'false'; ?>">
							<i class="bi bi-layout-text-window-reverse me-1"></i> Seções Home
						</a>
					</li>
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_8') ? 'active' : ''; ?>" id="tab8-btn" data-bs-toggle="tab" data-bs-target="#tab_8" href="#tab_8" role="tab" aria-controls="tab_8" aria-selected="<?= ($active_tab == 'tab_8') ? 'true' : 'false'; ?>">
							<i class="bi bi-palette me-1"></i> Cores
						</a>
					</li>
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_9') ? 'active' : ''; ?>" id="tab9-btn" data-bs-toggle="tab" data-bs-target="#tab_9" href="#tab_9" role="tab" aria-controls="tab_9" aria-selected="<?= ($active_tab == 'tab_9') ? 'true' : 'false'; ?>">
							<i class="bi bi-hourglass-split me-1"></i> Preloader
						</a>
					</li>
					<li class="nav-item" role="presentation">
						<a class="nav-link <?= ($active_tab == 'tab_10') ? 'active' : ''; ?>" id="tab10-btn" data-bs-toggle="tab" data-bs-target="#tab_10" href="#tab_10" role="tab" aria-controls="tab_10" aria-selected="<?= ($active_tab == 'tab_10') ? 'true' : 'false'; ?>">
							<i class="bi bi-shield-check text-primary me-1"></i> reCAPTCHA
						</a>
					</li>
				</ul>
			</div>

			<div class="card-body p-4">
				<div class="tab-content" id="settingsTabsContent">

					<!-- ========================================================
					     ABA 1: LOGOTIPOS OFICIAIS (CLARA & ESCURA)
					     ======================================================== -->
					<div class="tab-pane fade <?= ($active_tab == 'tab_1') ? 'show active' : ''; ?>" id="tab_1" role="tabpanel" aria-labelledby="tab1-btn">
						<div class="alert alert-info border-info-subtle bg-info-subtle d-flex align-items-center gap-2 mb-4">
							<i class="bi bi-info-circle-fill text-info fs-5 flex-shrink-0"></i>
							<div class="small">
								<strong>Central Oficial de Logotipos:</strong> Configure aqui os dois tipos de logotipos do sistema. A <strong>Logo Clara</strong> é exibida na barra lateral e cabeçalho do Painel Administrativo e em superfícies escuras do portal público. A <strong>Logo Escura</strong> é utilizada nas superfícies claras com alto contraste.
							</div>
						</div>

						<div class="row g-4">
							<!-- CARD 1: LOGO CLARA (OFICIAL • PAINEL ADMINISTRATIVO & SUPERFÍCIES ESCURAS) -->
							<div class="col-lg-6">
								<div class="card border shadow-xs h-100">
									<div class="card-header bg-body-tertiary d-flex align-items-center justify-content-between py-3">
										<div class="d-flex align-items-center gap-2">
											<i class="bi bi-sun text-warning fs-5"></i>
											<h6 class="mb-0 fw-bold">Logo Clara (Oficial)</h6>
										</div>
										<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Painel Administrativo & Topo do Portal</span>
									</div>
									<div class="card-body p-4 d-flex flex-column justify-content-between">
										<div>
											<p class="small text-body-secondary mb-3">
												Logotipo oficial com tipografia e ícones em cores claras/brancas. Utilizada na <strong>barra lateral do Painel Administrativo</strong>, na barra de navegação teal e no rodapé do portal.
											</p>
											<label class="form-label fw-bold text-body mb-2 small text-uppercase">Pré-visualização (Simulação de Barra Escura)</label>
											<div class="p-3 rounded-3 text-center mb-3 shadow-xs" style="background-color: #0b1320; border: 1px solid #1a2536; min-height: 120px; display: flex; align-items: center; justify-content: center;">
												<?php if(!empty($logo) && file_exists(__DIR__ . '/../assets/uploads/'.$logo)): ?>
													<img src="../assets/uploads/<?= htmlspecialchars($logo); ?>" alt="Logo Clara Oficial" class="img-fluid" style="max-height: 75px; max-width: 100%; object-fit: contain;">
												<?php elseif(file_exists(__DIR__ . '/../assets/uploads/logo.png')): ?>
													<img src="../assets/uploads/logo.png" alt="Logo Clara Padrão" class="img-fluid" style="max-height: 75px; max-width: 100%; object-fit: contain;">
												<?php else: ?>
													<span class="text-white-50 fst-italic small"><i class="bi bi-image me-1"></i> Nenhuma logo clara cadastrada</span>
												<?php endif; ?>
											</div>
										</div>

										<form action="" method="post" enctype="multipart/form-data">
											<input type="hidden" name="active_tab" value="tab_1">
											<div class="mb-3">
												<label class="form-label fw-semibold small text-body">Enviar Nova Logo Clara</label>
												<input type="file" name="photo_logo" class="form-control" accept="image/png, image/jpeg, image/jpg, image/webp, image/svg+xml" required>
												<div class="form-text small mt-1">
													Formatos aceitos: PNG, WEBP, SVG ou JPG transparente (sugestão: 240x70 px).
												</div>
											</div>
											<button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-3 shadow-sm w-100 justify-content-center" name="form1">
												<i class="bi bi-cloud-arrow-up-fill"></i> Atualizar Logo Clara
											</button>
										</form>
									</div>
								</div>
							</div>

							<!-- CARD 2: LOGO ESCURA (OFICIAL • SUPERFÍCIES CLARAS & FUNDO BRANCO) -->
							<div class="col-lg-6">
								<div class="card border shadow-xs h-100">
									<div class="card-header bg-body-tertiary d-flex align-items-center justify-content-between py-3">
										<div class="d-flex align-items-center gap-2">
											<i class="bi bi-moon-stars text-info fs-5"></i>
											<h6 class="mb-0 fw-bold">Logo Escura (Oficial)</h6>
										</div>
										<span class="badge bg-secondary-subtle text-body border">Superfícies Claras & Fundo Branco</span>
									</div>
									<div class="card-body p-4 d-flex flex-column justify-content-between">
										<div>
											<p class="small text-body-secondary mb-3">
												Logotipo oficial com tipografia e ícones em tom escuro (Teal Hospitalar / Slate). Utilizada quando o portal ou elementos estão sobre superfícies brancas/claras para contraste nítido.
											</p>
											<label class="form-label fw-bold text-body mb-2 small text-uppercase">Pré-visualização (Simulação de Fundo Claro)</label>
											<div class="p-3 rounded-3 text-center mb-3 shadow-xs border" style="background-color: #ffffff; background-image: radial-gradient(rgba(0,0,0,0.08) 1px, transparent 0); background-size: 14px 14px; min-height: 120px; display: flex; align-items: center; justify-content: center;">
												<?php if(!empty($logo_dark) && file_exists(__DIR__ . '/../assets/uploads/'.$logo_dark)): ?>
													<img src="../assets/uploads/<?= htmlspecialchars($logo_dark); ?>" alt="Logo Escura Oficial" class="img-fluid" style="max-height: 75px; max-width: 100%; object-fit: contain;">
												<?php elseif(file_exists(__DIR__ . '/../assets/uploads/logo-dark.png')): ?>
													<img src="../assets/uploads/logo-dark.png" alt="Logo Escura Padrão" class="img-fluid" style="max-height: 75px; max-width: 100%; object-fit: contain;">
												<?php else: ?>
													<span class="text-body-secondary fst-italic small"><i class="bi bi-image me-1"></i> Nenhuma logo escura cadastrada</span>
												<?php endif; ?>
											</div>
										</div>

										<form action="" method="post" enctype="multipart/form-data">
											<input type="hidden" name="active_tab" value="tab_1">
											<div class="mb-3">
												<label class="form-label fw-semibold small text-body">Enviar Nova Logo Escura</label>
												<input type="file" name="photo_logo_dark" class="form-control" accept="image/png, image/jpeg, image/jpg, image/webp, image/svg+xml" required>
												<div class="form-text small mt-1">
													Formatos aceitos: PNG, WEBP, SVG ou JPG transparente (sugestão: 240x70 px).
												</div>
											</div>
											<button type="submit" class="btn btn-dark d-inline-flex align-items-center gap-2 px-3 shadow-sm w-100 justify-content-center" name="form1_dark">
												<i class="bi bi-cloud-arrow-up-fill"></i> Atualizar Logo Escura
											</button>
										</form>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- ========================================================
					     ABA 2: FAVICON
					     ======================================================== -->
					<div class="tab-pane fade <?= ($active_tab == 'tab_2') ? 'show active' : ''; ?>" id="tab_2" role="tabpanel" aria-labelledby="tab2-btn">
						<form action="" method="post" enctype="multipart/form-data">
							<input type="hidden" name="active_tab" value="tab_2">

							<div class="row g-4 align-items-center">
								<div class="col-lg-5">
									<label class="form-label fw-bold text-body mb-2">Favicon Ativo & Simulação de Aba</label>
									<div class="border rounded-3 p-3 bg-body-tertiary shadow-xs">
										<!-- Mockup de aba do navegador -->
										<div class="d-flex align-items-center gap-2 px-3 py-2 bg-body rounded-2 border shadow-sm" style="max-width: 260px;">
											<?php if(!empty($favicon) && file_exists('../assets/uploads/'.$favicon)): ?>
												<img src="../assets/uploads/<?= htmlspecialchars($favicon); ?>" alt="Favicon" width="20" height="20" style="object-fit: contain;">
											<?php else: ?>
												<i class="bi bi-globe text-primary"></i>
											<?php endif; ?>
											<span class="small fw-semibold text-truncate text-body">Pronto Saúde • Portal</span>
											<i class="bi bi-x ms-auto text-body-secondary small"></i>
										</div>
									</div>
									<div class="form-text small mt-2">
										<i class="bi bi-info-circle text-primary me-1"></i>O favicon aparece na aba dos navegadores e favoritos. Dimensões recomendadas: <strong>32x32 px</strong> ou <strong>64x64 px</strong> (PNG ou ICO).
									</div>
								</div>

								<div class="col-lg-7">
									<label class="form-label fw-bold text-body mb-2">Enviar Novo Favicon</label>
									<input type="file" name="photo_favicon" class="form-control" accept="image/x-icon, image/png, image/webp, image/svg+xml">
									<div class="d-flex align-items-center gap-2 mt-3">
										<button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 shadow-sm" name="form2">
											<i class="bi bi-cloud-arrow-up-fill"></i> Atualizar Favicon
										</button>
									</div>
								</div>
							</div>
						</form>
					</div>

					<!-- ========================================================
					     ABA 3: CONTEÚDO GERAL & LOCALIZAÇÃO
					     ======================================================== -->
					<div class="tab-pane fade <?= ($active_tab == 'tab_3') ? 'show active' : ''; ?>" id="tab_3" role="tabpanel" aria-labelledby="tab3-btn">
						<form action="" method="post">
							<input type="hidden" name="active_tab" value="tab_3">

							<!-- Seção 1: Identidade Institucional -->
							<div class="card border mb-4 shadow-xs">
								<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary">
									<i class="bi bi-building me-1"></i> Textos do Rodapé Institucional
								</div>
								<div class="card-body">
									<div class="mb-3">
										<label class="form-label fw-semibold text-body">Sobre a Clínica (Rodapé)</label>
										<textarea class="form-control" name="footer_about" rows="3" placeholder="Breve resumo institucional exibido no rodapé do portal..."><?= htmlspecialchars($footer_about); ?></textarea>
									</div>
									<div class="mb-0">
										<label class="form-label fw-semibold text-body">Texto de Direitos Autorais (Copyright)</label>
										<div class="input-group">
											<span class="input-group-text bg-body-secondary"><i class="bi bi-c-circle text-body-secondary"></i></span>
											<input class="form-control" type="text" name="footer_copyright" value="<?= htmlspecialchars($footer_copyright); ?>" placeholder="Ex: Todos os direitos reservados.">
										</div>
									</div>
								</div>
							</div>

							<!-- Seção 2: Contatos Rápidos -->
							<div class="card border mb-4 shadow-xs">
								<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary">
									<i class="bi bi-telephone-inbound me-1"></i> Canais de Atendimento ao Paciente
								</div>
								<div class="card-body">
									<div class="row g-3">
										<div class="col-md-4">
											<label class="form-label fw-semibold text-body">E-mail Institucional</label>
											<div class="input-group">
												<span class="input-group-text bg-body-secondary"><i class="bi bi-envelope-at text-primary"></i></span>
												<input type="email" class="form-control" name="contact_email" value="<?= htmlspecialchars($contact_email); ?>" placeholder="contato@clinica.com.br">
											</div>
										</div>
										<div class="col-md-4">
											<label class="form-label fw-semibold text-body">Telefone / WhatsApp Principal</label>
											<div class="input-group">
												<span class="input-group-text bg-body-secondary"><i class="bi bi-telephone text-success"></i></span>
												<input type="text" class="form-control mask-phone" name="contact_phone" value="<?= htmlspecialchars($contact_phone); ?>" placeholder="(00) 00000-0000">
											</div>
										</div>
										<div class="col-md-4">
											<label class="form-label fw-semibold text-body">FAX / Linha Secundária</label>
											<div class="input-group">
												<span class="input-group-text bg-body-secondary"><i class="bi bi-printer text-body-secondary"></i></span>
												<input type="text" class="form-control mask-phone" name="contact_fax" value="<?= htmlspecialchars($contact_fax); ?>" placeholder="(00) 0000-0000">
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- Seção 3: Endereço & Localização Inteligente -->
							<div class="card border mb-4 shadow-xs">
								<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary">
									<i class="bi bi-geo-alt-fill me-1"></i> Endereço da Unidade Principal & Localização
								</div>
								<div class="card-body">
									
									<!-- Busca por CEP com ViaCEP e Auto Focus -->
									<div class="p-3 bg-body-tertiary rounded-3 border mb-3">
										<div class="row g-2 align-items-center">
											<div class="col-sm-4 col-md-3">
												<label class="form-label small fw-bold mb-1">Buscar por CEP:</label>
												<div class="input-group input-group-sm">
													<span class="input-group-text"><i class="bi bi-search text-primary"></i></span>
													<input type="text" class="form-control mask-cep" id="busca_cep" placeholder="00000-000" maxlength="9">
												</div>
											</div>
											<div class="col-sm-3 col-md-2">
												<label class="form-label small fw-bold mb-1">Número:</label>
												<input type="text" class="form-control form-control-sm" id="numero_endereco" placeholder="Nº">
											</div>
											<div class="col-sm-5 col-md-7">
												<span class="small text-body-secondary d-block mt-3">
													<i class="bi bi-lightning-charge-fill text-warning me-1"></i>Preenchimento automático do endereço via consulta oficial.
												</span>
											</div>
										</div>
									</div>

									<div class="mb-3">
										<label class="form-label fw-semibold text-body">Endereço Completo do Estabelecimento</label>
										<textarea class="form-control" name="contact_address" id="contact_address_field" rows="2" placeholder="Ex: Av. Principal, 1234, Sala 101 - Centro, Cidade - UF"><?= htmlspecialchars($contact_address); ?></textarea>
									</div>

									<div class="mb-3">
										<label class="form-label fw-semibold text-body">Código de Incorporação do Mapa (Google Maps iFrame)</label>
										<textarea class="form-control font-monospace small" name="contact_map_iframe" id="contact_map_iframe_field" rows="3" placeholder="<iframe src='https://www.google.com/maps/embed?...' ...></iframe>"><?= $contact_map_iframe; ?></textarea>
										<div class="form-text small">Cole o código de compartilhamento <code>&lt;iframe&gt;</code> gerado no Google Maps.</div>
									</div>

									<?php if(!empty($contact_map_iframe)): ?>
									<div class="border rounded-3 overflow-hidden shadow-xs mt-3">
										<div class="bg-body-secondary py-1 px-3 small fw-bold text-body-secondary">
											<i class="bi bi-eye me-1"></i> Pré-visualização do Mapa no Site:
										</div>
										<div class="ratio ratio-21x9" style="max-height: 220px;">
											<?= $contact_map_iframe; ?>
										</div>
									</div>
									<?php endif; ?>

								</div>
							</div>

							<button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 shadow-sm" name="form3">
								<i class="bi bi-check-circle-fill"></i> Salvar Conteúdo Geral
							</button>
						</form>
					</div>

					<!-- ========================================================
					     ABA 4: CONTATO & E-MAIL
					     ======================================================== -->
					<div class="tab-pane fade <?= ($active_tab == 'tab_4') ? 'show active' : ''; ?>" id="tab_4" role="tabpanel" aria-labelledby="tab4-btn">
						<form action="" method="post">
							<input type="hidden" name="active_tab" value="tab_4">

							<div class="row g-4">
								<div class="col-lg-6">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary">
											<i class="bi bi-inbox-fill me-1"></i> Destino das Mensagens
										</div>
										<div class="card-body">
											<div class="mb-3">
												<label class="form-label fw-semibold text-body">E-mail de Recebimento <span class="text-danger">*</span></label>
												<div class="input-group">
													<span class="input-group-text bg-body-secondary"><i class="bi bi-envelope-check text-primary"></i></span>
													<input type="email" class="form-control" name="receive_email" value="<?= htmlspecialchars($receive_email); ?>" required placeholder="recebimento@clinica.com.br">
												</div>
												<div class="form-text small">Para onde serão enviadas as dúvidas dos pacientes enviadas no formulário "Fale Conosco".</div>
											</div>

											<div class="mb-0">
												<label class="form-label fw-semibold text-body">Assunto do E-mail <span class="text-danger">*</span></label>
												<div class="input-group">
													<span class="input-group-text bg-body-secondary"><i class="bi bi-card-heading text-body-secondary"></i></span>
													<input type="text" class="form-control" name="receive_email_subject" value="<?= htmlspecialchars($receive_email_subject); ?>" required placeholder="Ex: Novo Contato via Portal Pronto Saúde">
												</div>
											</div>
										</div>
									</div>
								</div>

								<div class="col-lg-6">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary">
											<i class="bi bi-chat-heart-fill me-1"></i> Resposta ao Paciente
										</div>
										<div class="card-body">
											<div class="mb-0">
												<label class="form-label fw-semibold text-body">Mensagem de Agradecimento <span class="text-danger">*</span></label>
												<textarea class="form-control" name="receive_email_thank_you_message" rows="5" required placeholder="Agradecemos seu contato! Responderemos em até 24 horas úteis..."><?= htmlspecialchars($receive_email_thank_you_message); ?></textarea>
												<div class="form-text small">Mensagem exibida ao paciente na tela imediatamente após o envio com sucesso.</div>
											</div>
										</div>
									</div>
								</div>
							</div>

							<div class="mt-4">
								<button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 shadow-sm" name="form4">
									<i class="bi bi-check-circle-fill"></i> Salvar Configurações de E-mail
								</button>
							</div>
						</form>
					</div>

					<!-- ========================================================
					     ABA 5: NOTÍCIAS & WIDGETS
					     ======================================================== -->
					<div class="tab-pane fade <?= ($active_tab == 'tab_5') ? 'show active' : ''; ?>" id="tab_5" role="tabpanel" aria-labelledby="tab5-btn">
						<form action="" method="post">
							<input type="hidden" name="active_tab" value="tab_5">

							<p class="text-body-secondary small mb-4">
								<i class="bi bi-info-circle text-primary me-1"></i>Defina a quantidade de postagens a serem exibidas nos blocos dinâmicos do portal.
							</p>

							<div class="row g-4">
								<!-- Rodapé -->
								<div class="col-md-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary">
											<i class="bi bi-layout-sidebar-inset-reverse me-1"></i> Notícias no Rodapé
										</div>
										<div class="card-body">
											<div class="mb-3">
												<label class="form-label fw-semibold text-body">Postagens Recentes</label>
												<input type="number" class="form-control" name="total_recent_news_footer" value="<?= htmlspecialchars($total_recent_news_footer); ?>" min="0" max="20">
											</div>
											<div class="mb-0">
												<label class="form-label fw-semibold text-body">Postagens Populares</label>
												<input type="number" class="form-control" name="total_popular_news_footer" value="<?= htmlspecialchars($total_popular_news_footer); ?>" min="0" max="20">
											</div>
										</div>
									</div>
								</div>

								<!-- Barra Lateral -->
								<div class="col-md-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary">
											<i class="bi bi-layout-sidebar-reverse me-1"></i> Notícias na Barra Lateral
										</div>
										<div class="card-body">
											<div class="mb-3">
												<label class="form-label fw-semibold text-body">Postagens Recentes</label>
												<input type="number" class="form-control" name="total_recent_news_sidebar" value="<?= htmlspecialchars($total_recent_news_sidebar); ?>" min="0" max="20">
											</div>
											<div class="mb-0">
												<label class="form-label fw-semibold text-body">Postagens Populares</label>
												<input type="number" class="form-control" name="total_popular_news_sidebar" value="<?= htmlspecialchars($total_popular_news_sidebar); ?>" min="0" max="20">
											</div>
										</div>
									</div>
								</div>

								<!-- Página Inicial -->
								<div class="col-md-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary">
											<i class="bi bi-house me-1"></i> Notícias na Página Inicial
										</div>
										<div class="card-body">
											<div class="mb-0">
												<label class="form-label fw-semibold text-body">Postagens Recentes na Home</label>
												<input type="number" class="form-control" name="total_recent_news_home_page" value="<?= htmlspecialchars($total_recent_news_home_page); ?>" min="0" max="20">
												<div class="form-text small mt-2">Quantidade de cartões na seção de blog da Home.</div>
											</div>
										</div>
									</div>
								</div>
							</div>

							<div class="mt-4">
								<button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 shadow-sm" name="form5">
									<i class="bi bi-check-circle-fill"></i> Salvar Quantidades de Notícias
								</button>
							</div>
						</form>
					</div>

					<!-- ========================================================
					     ABA 6: SEO & METADADOS DA HOME
					     ======================================================== -->
					<div class="tab-pane fade <?= ($active_tab == 'tab_6') ? 'show active' : ''; ?>" id="tab_6" role="tabpanel" aria-labelledby="tab6-btn">
						<form action="" method="post" enctype="multipart/form-data">
							<input type="hidden" name="active_tab" value="tab_6">

							<!-- Prévias lado a lado: Google SERP + Card Social WhatsApp/Redes -->
							<div class="row g-4 mb-4">
								<!-- Simulador de Busca do Google (SERP Preview) -->
								<div class="col-lg-6">
									<div class="card border h-100 shadow-xs">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary d-flex align-items-center justify-content-between">
											<span><i class="bi bi-google me-1"></i> Prévia no Google (SERP)</span>
											<span class="badge bg-secondary-subtle text-secondary small">Busca Orgânica</span>
										</div>
										<div class="card-body bg-body">
											<div class="p-3 border rounded-3 bg-body-tertiary h-100">
												<div class="small text-body-secondary d-flex align-items-center gap-1 mb-1">
													<i class="bi bi-globe"></i>
													<span><?= BASE_URL; ?></span>
												</div>
												<div class="h5 text-primary mb-1 fw-semibold text-truncate" id="serpTitlePreview">
													<?= !empty($meta_title_home) ? htmlspecialchars($meta_title_home) : 'Pronto Saúde • Cuidados Médicos e Especialidades'; ?>
												</div>
												<div class="small text-body-secondary" id="serpDescPreview" style="line-height: 1.4;">
													<?= !empty($meta_description_home) ? htmlspecialchars($meta_description_home) : 'Clínica médica moderna com especialidades integradas, agendamento de consultas e exames rápidos.'; ?>
												</div>
											</div>
										</div>
									</div>
								</div>

								<!-- Simulador de Compartilhamento Social (WhatsApp, Facebook, LinkedIn) -->
								<div class="col-lg-6">
									<div class="card border h-100 shadow-xs">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-success d-flex align-items-center justify-content-between">
											<span><i class="bi bi-whatsapp me-1"></i> Prévia Social (WhatsApp / Redes)</span>
											<span class="badge bg-success-subtle text-success small">Proporção 1.91:1</span>
										</div>
										<div class="card-body bg-body">
											<div class="border rounded-3 overflow-hidden bg-body-tertiary shadow-xs">
												<div class="ratio ratio-16x9 bg-dark position-relative" style="max-height: 180px;">
													<?php
													$current_og_url = !empty($og_image_home) && file_exists('../assets/uploads/' . $og_image_home)
														? '../assets/uploads/' . $og_image_home
														: '../assets/uploads/department-1.png';
													?>
													<img src="<?= $current_og_url; ?>" id="ogImagePreviewHome" class="w-100 h-100 object-fit-cover" alt="Prévia Social Home">
												</div>
												<div class="p-3 bg-body">
													<div class="small text-uppercase text-body-secondary fw-semibold letter-spacing-1 mb-1">
														<?= parse_url(BASE_URL, PHP_URL_HOST) ?: 'prontosaude.com.br'; ?>
													</div>
													<div class="fw-bold text-body text-truncate mb-1" id="socialTitlePreviewHome">
														<?= !empty($meta_title_home) ? htmlspecialchars($meta_title_home) : 'Pronto Saúde • Cuidados Médicos e Especialidades'; ?>
													</div>
													<div class="small text-body-secondary text-truncate" id="socialDescPreviewHome">
														<?= !empty($meta_description_home) ? htmlspecialchars($meta_description_home) : 'Clínica médica moderna com especialidades integradas, agendamento de consultas e exames rápidos.'; ?>
													</div>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- Upload da Imagem com Dimensões e Proporções Oficiais -->
							<div class="card border-primary border-opacity-25 shadow-xs mb-4 bg-primary bg-opacity-10 rounded-3">
								<div class="card-body p-3">
									<div class="row align-items-center g-3">
										<div class="col-md-7">
											<div class="d-flex align-items-center gap-2 mb-1">
												<i class="bi bi-image-fill fs-5 text-primary"></i>
												<h6 class="mb-0 fw-bold text-primary">Imagem de Compartilhamento Social (Open Graph / og:image)</h6>
											</div>
											<p class="small text-body-secondary mb-2">
												Esta é a imagem exibida automaticamente em tamanho grande quando links do portal são compartilhados no <strong>WhatsApp, Facebook, LinkedIn e Twitter/X</strong>.
											</p>
											<div class="d-flex flex-wrap gap-2 small">
												<span class="badge bg-primary text-white"><i class="bi bi-aspect-ratio me-1"></i> Proporção Ideal: 1.91:1</span>
												<span class="badge bg-dark text-white"><i class="bi bi-arrows-fullscreen me-1"></i> Tamanho Recomendado: 1200 x 630 px</span>
												<span class="badge bg-body-tertiary text-body border"><i class="bi bi-file-earmark-check me-1"></i> Formatos: JPG, PNG, WEBP</span>
											</div>
										</div>
										<div class="col-md-5">
											<label class="form-label fw-semibold small text-body mb-1">Trocar Imagem de Compartilhamento da Home</label>
											<input type="file" name="og_image_home" id="ogImageFileInputHome" class="form-control" accept="image/png, image/jpeg, image/webp">
											<div class="form-text small mt-1">Dica: mantenha textos e logomarcas centralizados.</div>
										</div>
									</div>
								</div>
							</div>

							<div class="row g-3">
								<div class="col-12">
									<div class="d-flex justify-content-between align-items-center">
										<label class="form-label fw-semibold text-body mb-1">Meta Título da Página Inicial (Title Tag)</label>
										<span class="small text-body-secondary" id="titleCharCount">0 / 60</span>
									</div>
									<input type="text" name="meta_title_home" id="metaTitleInput" class="form-control" value="<?= htmlspecialchars($meta_title_home); ?>" maxlength="80" placeholder="Ex: Pronto Saúde • Medicina Integrada e Exames em Nova Iguaçu">
									<div class="form-text small">Recomendado manter até 60 caracteres para não ser truncado no Google.</div>
								</div>

								<div class="col-12">
									<label class="form-label fw-semibold text-body mb-1">Palavras-chave (Meta Keywords)</label>
									<textarea class="form-control no-summernote" data-no-summernote="true" name="meta_keyword_home" rows="2" placeholder="saúde, clínica médica, exames, consultas, cardiologia, pediatria..."><?= htmlspecialchars(strip_tags($meta_keyword_home)); ?></textarea>
									<div class="form-text small">Separe as palavras-chave por vírgulas.</div>
								</div>

								<div class="col-12">
									<div class="d-flex justify-content-between align-items-center">
										<label class="form-label fw-semibold text-body mb-1">Meta Descrição da Página Inicial (Meta Description)</label>
										<span class="small text-body-secondary" id="descCharCount">0 / 160</span>
									</div>
									<textarea class="form-control no-summernote" data-no-summernote="true" name="meta_description_home" id="metaDescInput" rows="3" maxlength="200" placeholder="Resumo atrativo da clínica para os pacientes que encontram o site no Google..."><?= htmlspecialchars(trim(preg_replace('/\s+/', ' ', strip_tags($meta_description_home)))); ?></textarea>
									<div class="form-text small">Recomendado entre 140 e 160 caracteres (sem tags HTML).</div>
								</div>
							</div>

							<div class="mt-4">
								<button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 shadow-sm" name="form6">
									<i class="bi bi-check-circle-fill"></i> Salvar Metadados e Imagem de SEO
								</button>
							</div>
						</form>
					</div>

					<!-- ========================================================
					     ABA 7: SEÇÕES DA PÁGINA INICIAL
					     ======================================================== -->
					<div class="tab-pane fade <?= ($active_tab == 'tab_7') ? 'show active' : ''; ?>" id="tab_7" role="tabpanel" aria-labelledby="tab7-btn">
						<form action="" method="post">
							<input type="hidden" name="active_tab" value="tab_7">

							<div class="alert alert-info d-flex align-items-center gap-2 mb-4 rounded-3 border-0 shadow-sm" style="background: rgba(13, 202, 240, 0.12); color: #055160;">
								<i class="bi bi-info-circle-fill fs-4 text-info"></i>
								<div class="small">
									Personalize os títulos, subtítulos e a visibilidade de cada uma das seções da página inicial do portal.
								</div>
							</div>

							<div class="row g-4">

								<!-- 0. Box Fixo na Hero (Card de Agendamento Rápido em 1 Minuto) -->
								<div class="col-12">
									<div class="card border border-primary shadow-sm">
										<div class="card-header bg-primary-subtle d-flex flex-wrap align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-primary fs-6">
												<i class="bi bi-layout-sidebar-inset me-1"></i> Box Fixo da Hero (Card de Agendamento Rápido em 1 Minuto)
											</span>
											<div class="d-flex align-items-center gap-2">
												<span class="small fw-semibold text-muted">Exibir Card na Hero:</span>
												<div class="form-check form-switch m-0">
													<input class="form-check-input" type="checkbox" name="hero_box_status" value="1" id="swHeroBox" <?= ($hero_box_status == 1) ? 'checked' : ''; ?>>
												</div>
											</div>
										</div>
										<div class="card-body">
											<div class="row g-3 mb-3">
												<div class="col-md-3">
													<label class="form-label small fw-semibold mb-1">Badge Superior Esquerdo</label>
													<input type="text" name="hero_box_badge_left" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_badge_left); ?>" placeholder="Ex: ATENDIMENTO ÁGIL">
												</div>
												<div class="col-md-3">
													<label class="form-label small fw-semibold mb-1">Badge Superior Direito</label>
													<input type="text" name="hero_box_badge_right" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_badge_right); ?>" placeholder="Ex: Retorno Rápido">
												</div>
												<div class="col-md-6">
													<label class="form-label small fw-semibold mb-1">Título do Box</label>
													<input type="text" name="hero_box_title" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_title); ?>" placeholder="Ex: Agendamento em 1 Minuto">
												</div>
												<div class="col-12">
													<label class="form-label small fw-semibold mb-1">Descrição / Instrução</label>
													<input type="text" name="hero_box_desc" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_desc); ?>" placeholder="Ex: Escolha o serviço desejado e fale diretamente com a nossa recepção:">
												</div>
											</div>

											<h6 class="fw-bold text-body-secondary border-bottom pb-2 mb-3 small text-uppercase">
												<i class="bi bi-grid-fill text-primary me-1"></i> 4 Botões de Acesso Rápido do Card
											</h6>

											<div class="row g-3 mb-3">
												<!-- Item 1 -->
												<div class="col-md-6 col-lg-3">
													<div class="p-2 border rounded bg-body-tertiary">
														<span class="badge bg-secondary mb-2">Botão 1</span>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-1">Ícone FontAwesome</label>
															<div class="input-group input-group-sm pronto-icon-picker-group">
																<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($hero_box_item1_icon ?: 'fas fa-icons'); ?>"></i></span>
																<input type="text" name="hero_box_item1_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($hero_box_item1_icon); ?>" placeholder="fas fa-user-md" autocomplete="off">
																<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
															</div>
														</div>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-0">Título</label>
															<input type="text" name="hero_box_item1_title" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item1_title); ?>" placeholder="Consultas">
														</div>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-0">Subtítulo</label>
															<input type="text" name="hero_box_item1_subtitle" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item1_subtitle); ?>" placeholder="Diversas Áreas">
														</div>
														<div class="mb-0">
															<label class="form-label extra-small fw-semibold mb-0">Link / Destino</label>
															<input type="text" name="hero_box_item1_url" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item1_url); ?>" placeholder="servicos.php">
														</div>
													</div>
												</div>

												<!-- Item 2 -->
												<div class="col-md-6 col-lg-3">
													<div class="p-2 border rounded bg-body-tertiary">
														<span class="badge bg-secondary mb-2">Botão 2</span>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-1">Ícone FontAwesome</label>
															<div class="input-group input-group-sm pronto-icon-picker-group">
																<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($hero_box_item2_icon ?: 'fas fa-icons'); ?>"></i></span>
																<input type="text" name="hero_box_item2_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($hero_box_item2_icon); ?>" placeholder="fas fa-flask" autocomplete="off">
																<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
															</div>
														</div>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-0">Título</label>
															<input type="text" name="hero_box_item2_title" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item2_title); ?>" placeholder="Exames">
														</div>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-0">Subtítulo</label>
															<input type="text" name="hero_box_item2_subtitle" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item2_subtitle); ?>" placeholder="Laudos Precisos">
														</div>
														<div class="mb-0">
															<label class="form-label extra-small fw-semibold mb-0">Link / Destino</label>
															<input type="text" name="hero_box_item2_url" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item2_url); ?>" placeholder="servicos.php">
														</div>
													</div>
												</div>

												<!-- Item 3 -->
												<div class="col-md-6 col-lg-3">
													<div class="p-2 border rounded bg-body-tertiary">
														<span class="badge bg-secondary mb-2">Botão 3</span>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-1">Ícone FontAwesome</label>
															<div class="input-group input-group-sm pronto-icon-picker-group">
																<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($hero_box_item3_icon ?: 'fas fa-icons'); ?>"></i></span>
																<input type="text" name="hero_box_item3_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($hero_box_item3_icon); ?>" placeholder="fas fa-tooth" autocomplete="off">
																<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
															</div>
														</div>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-0">Título</label>
															<input type="text" name="hero_box_item3_title" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item3_title); ?>" placeholder="Odontologia">
														</div>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-0">Subtítulo</label>
															<input type="text" name="hero_box_item3_subtitle" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item3_subtitle); ?>" placeholder="Tratamento Dental">
														</div>
														<div class="mb-0">
															<label class="form-label extra-small fw-semibold mb-0">Link / Destino</label>
															<input type="text" name="hero_box_item3_url" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item3_url); ?>" placeholder="odontologia.php">
														</div>
													</div>
												</div>

												<!-- Item 4 -->
												<div class="col-md-6 col-lg-3">
													<div class="p-2 border rounded bg-body-tertiary">
														<span class="badge bg-secondary mb-2">Botão 4</span>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-1">Ícone FontAwesome</label>
															<div class="input-group input-group-sm pronto-icon-picker-group">
																<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($hero_box_item4_icon ?: 'fas fa-icons'); ?>"></i></span>
																<input type="text" name="hero_box_item4_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($hero_box_item4_icon); ?>" placeholder="fas fa-id-card" autocomplete="off">
																<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
															</div>
														</div>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-0">Título</label>
															<input type="text" name="hero_box_item4_title" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item4_title); ?>" placeholder="Fidelidade">
														</div>
														<div class="mb-1">
															<label class="form-label extra-small fw-semibold mb-0">Subtítulo</label>
															<input type="text" name="hero_box_item4_subtitle" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item4_subtitle); ?>" placeholder="Até 50% Desconto">
														</div>
														<div class="mb-0">
															<label class="form-label extra-small fw-semibold mb-0">Link / Destino</label>
															<input type="text" name="hero_box_item4_url" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_item4_url); ?>" placeholder="fidelidade.php">
														</div>
													</div>
												</div>
											</div>

											<h6 class="fw-bold text-body-secondary border-bottom pb-2 mb-3 small text-uppercase">
												<i class="bi bi-box-arrow-up-right text-primary me-1"></i> Botão Inferior de Ação Principal (CTA)
											</h6>

											<div class="row g-3">
												<div class="col-md-6">
													<label class="form-label small fw-semibold mb-1">Texto do Botão CTA</label>
													<input type="text" name="hero_box_btn_text" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_btn_text); ?>" placeholder="Ex: CONHEÇA O CARTÃO FIDELIDADE">
												</div>
												<div class="col-md-6">
													<label class="form-label small fw-semibold mb-1">Link / Destino do Botão CTA</label>
													<input type="text" name="hero_box_btn_url" class="form-control form-control-sm" value="<?= htmlspecialchars($hero_box_btn_url); ?>" placeholder="Ex: fidelidade.php">
												</div>
											</div>
										</div>
									</div>
								</div>

								<!-- 1. Diferenciais Clínicos & Saúde Preventiva (3 Cards) -->
								<div class="col-12">
									<div class="card border border-success shadow-sm">
										<div class="card-header bg-success-subtle d-flex flex-wrap align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-success fs-6">
												<i class="bi bi-shield-plus me-1"></i> 2ª Seção: Diferenciais Clínicos &amp; Saúde Preventiva (3 Cards)
											</span>
											<div class="d-flex align-items-center gap-2">
												<span class="small fw-semibold text-muted">Exibir Seção:</span>
												<div class="form-check form-switch m-0">
													<input class="form-check-input" type="checkbox" name="home_risco_status" value="1" id="swHomeRisco" <?= ($home_risco_status == 1) ? 'checked' : ''; ?>>
												</div>
											</div>
										</div>
										<div class="card-body">
											<div class="row g-3 mb-4">
												<div class="col-md-4">
													<label class="form-label small fw-semibold mb-1">Badge Superior</label>
													<input type="text" name="home_risco_badge" class="form-control form-control-sm" value="<?= htmlspecialchars($home_risco_badge); ?>" placeholder="Ex: Saúde Preventiva & Cuidado Integrado">
												</div>
												<div class="col-md-8">
													<label class="form-label small fw-semibold mb-1">Título Principal da Seção</label>
													<input type="text" name="home_risco_title" class="form-control form-control-sm" value="<?= htmlspecialchars($home_risco_title); ?>" placeholder="Ex: O cuidado com sua saúde não pode esperar">
												</div>
												<div class="col-12">
													<label class="form-label small fw-semibold mb-1">Subtítulo / Descrição Superior</label>
													<textarea name="home_risco_subtitle" class="form-control form-control-sm no-summernote" rows="2" placeholder="Ex: Prevenção e diagnóstico precoce garantem longevidade e bem-estar para você e sua família."><?= htmlspecialchars($home_risco_subtitle); ?></textarea>
												</div>
											</div>

											<h6 class="fw-bold text-body-secondary border-bottom pb-2 mb-3 small text-uppercase">
												<i class="bi bi-collection-fill text-success me-1"></i> Os 3 Cards de Diferenciais
											</h6>

											<div class="row g-3">
												<!-- Card 1 -->
												<div class="col-md-4">
													<div class="p-3 border rounded bg-body-tertiary h-100">
														<span class="badge bg-success-subtle text-success border border-success-subtle mb-2">Card 1</span>
														<div class="mb-2">
															<label class="form-label extra-small fw-semibold mb-1">Ícone FontAwesome</label>
															<div class="input-group input-group-sm pronto-icon-picker-group">
																<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($home_risco_item1_icon ?: 'fas fa-icons'); ?>"></i></span>
																<input type="text" name="home_risco_item1_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($home_risco_item1_icon); ?>" placeholder="fas fa-stethoscope" autocomplete="off">
																<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
															</div>
														</div>
														<div class="mb-2">
															<label class="form-label extra-small fw-semibold mb-0">Título</label>
															<input type="text" name="home_risco_item1_title" class="form-control form-control-sm" value="<?= htmlspecialchars($home_risco_item1_title); ?>" placeholder="Diagnóstico Ágil e Preciso">
														</div>
														<div class="mb-2">
															<label class="form-label extra-small fw-semibold mb-0">Descrição</label>
															<textarea name="home_risco_item1_desc" class="form-control form-control-sm no-summernote" rows="3" placeholder="Consultas especializadas e exames..."><?= htmlspecialchars($home_risco_item1_desc); ?></textarea>
														</div>
														<div class="mb-0">
															<label class="form-label extra-small fw-semibold mb-0">Texto do Destaque (Check Verde)</label>
															<input type="text" name="home_risco_item1_highlight" class="form-control form-control-sm" value="<?= htmlspecialchars($home_risco_item1_highlight); ?>" placeholder="Laudos rápidos e confiáveis.">
														</div>
													</div>
												</div>

												<!-- Card 2 -->
												<div class="col-md-4">
													<div class="p-3 border rounded bg-body-tertiary h-100">
														<span class="badge bg-success-subtle text-success border border-success-subtle mb-2">Card 2</span>
														<div class="mb-2">
															<label class="form-label extra-small fw-semibold mb-1">Ícone FontAwesome</label>
															<div class="input-group input-group-sm pronto-icon-picker-group">
																<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($home_risco_item2_icon ?: 'fas fa-icons'); ?>"></i></span>
																<input type="text" name="home_risco_item2_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($home_risco_item2_icon); ?>" placeholder="fas fa-user-doctor" autocomplete="off">
																<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
															</div>
														</div>
														<div class="mb-2">
															<label class="form-label extra-small fw-semibold mb-0">Título</label>
															<input type="text" name="home_risco_item2_title" class="form-control form-control-sm" value="<?= htmlspecialchars($home_risco_item2_title); ?>" placeholder="Corpo Clínico Humanizado">
														</div>
														<div class="mb-2">
															<label class="form-label extra-small fw-semibold mb-0">Descrição</label>
															<textarea name="home_risco_item2_desc" class="form-control form-control-sm no-summernote" rows="3" placeholder="Médicos especialistas dedicados..."><?= htmlspecialchars($home_risco_item2_desc); ?></textarea>
														</div>
														<div class="mb-0">
															<label class="form-label extra-small fw-semibold mb-0">Texto do Destaque (Check Verde)</label>
															<input type="text" name="home_risco_item2_highlight" class="form-control form-control-sm" value="<?= htmlspecialchars($home_risco_item2_highlight); ?>" placeholder="Atendimento com hora marcada.">
														</div>
													</div>
												</div>

												<!-- Card 3 -->
												<div class="col-md-4">
													<div class="p-3 border rounded bg-body-tertiary h-100">
														<span class="badge bg-success-subtle text-success border border-success-subtle mb-2">Card 3</span>
														<div class="mb-2">
															<label class="form-label extra-small fw-semibold mb-1">Ícone FontAwesome</label>
															<div class="input-group input-group-sm pronto-icon-picker-group">
																<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($home_risco_item3_icon ?: 'fas fa-icons'); ?>"></i></span>
																<input type="text" name="home_risco_item3_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($home_risco_item3_icon); ?>" placeholder="fas fa-wallet" autocomplete="off">
																<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
															</div>
														</div>
														<div class="mb-2">
															<label class="form-label extra-small fw-semibold mb-0">Título</label>
															<input type="text" name="home_risco_item3_title" class="form-control form-control-sm" value="<?= htmlspecialchars($home_risco_item3_title); ?>" placeholder="Economia Sem Carências">
														</div>
														<div class="mb-2">
															<label class="form-label extra-small fw-semibold mb-0">Descrição</label>
															<textarea name="home_risco_item3_desc" class="form-control form-control-sm no-summernote" rows="3" placeholder="Acesso a saúde de alta qualidade..."><?= htmlspecialchars($home_risco_item3_desc); ?></textarea>
														</div>
														<div class="mb-0">
															<label class="form-label extra-small fw-semibold mb-0">Texto do Destaque (Check Verde)</label>
															<input type="text" name="home_risco_item3_highlight" class="form-control form-control-sm" value="<?= htmlspecialchars($home_risco_item3_highlight); ?>" placeholder="Descontos reais de até 50%.">
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>
								</div>

								<!-- 2. Quem Somos / Centro Médico Moderno & Estatísticas -->
								<div class="col-12">
									<div class="card border border-info shadow-sm">
										<div class="card-header bg-info-subtle d-flex flex-wrap align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-info-emphasis fs-6">
												<i class="bi bi-hospital me-1"></i> 3ª Seção: Quem Somos &amp; Centro Médico Moderno (Estatísticas e Card de Destaque)
											</span>
											<div class="d-flex align-items-center gap-2">
												<span class="small fw-semibold text-muted">Exibir Seção:</span>
												<div class="form-check form-switch m-0">
													<input class="form-check-input" type="checkbox" name="home_about_status" value="1" id="swHomeAbout" <?= ($home_about_status == 1) ? 'checked' : ''; ?>>
												</div>
											</div>
										</div>
										<div class="card-body">
											<div class="row g-4 mb-4">
												<!-- Coluna Esquerda: Textos e 4 Estatísticas -->
												<div class="col-lg-6">
													<h6 class="fw-bold text-primary border-bottom pb-2 mb-3 small text-uppercase">
														<i class="bi bi-card-text me-1"></i> Apresentação Institucional
													</h6>
													<div class="mb-3">
														<label class="form-label small fw-semibold mb-1">Badge Superior</label>
														<input type="text" name="home_about_badge" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_badge); ?>" placeholder="Ex: Centro Médico Moderno">
													</div>
													<div class="mb-3">
														<label class="form-label small fw-semibold mb-1">Título Principal</label>
														<input type="text" name="home_about_title" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_title); ?>" placeholder="Ex: Referência em Cuidados Médicos e Odontológicos">
													</div>
													<div class="mb-4">
														<label class="form-label small fw-semibold mb-1">Texto Institucional Completo</label>
														<textarea name="home_about_desc" class="form-control form-control-sm no-summernote" rows="4" placeholder="Descrição completa da história e propósito da clínica..."><?= htmlspecialchars($home_about_desc); ?></textarea>
													</div>

													<h6 class="fw-bold text-primary border-bottom pb-2 mb-3 small text-uppercase">
														<i class="bi bi-bar-chart-fill me-1"></i> 4 Estatísticas / Métricas em Grid
													</h6>
													<div class="row g-2">
														<!-- Stat 1 -->
														<div class="col-6">
															<div class="p-2 border rounded bg-body-tertiary">
																<span class="badge bg-secondary mb-1">Métrica 1</span>
																<div class="mb-1">
																	<label class="form-label extra-small fw-semibold mb-1">Ícone</label>
																	<div class="input-group input-group-sm pronto-icon-picker-group">
																		<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($home_about_stat1_icon ?: 'fas fa-icons'); ?>"></i></span>
																		<input type="text" name="home_about_stat1_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($home_about_stat1_icon); ?>" placeholder="fas fa-user-md" autocomplete="off">
																		<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
																	</div>
																</div>
																<div class="mb-1">
																	<label class="form-label extra-small fw-semibold mb-0">Número / Valor</label>
																	<input type="text" name="home_about_stat1_val" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_stat1_val); ?>" placeholder="+15 Áreas">
																</div>
																<div>
																	<label class="form-label extra-small fw-semibold mb-0">Rótulo</label>
																	<input type="text" name="home_about_stat1_lbl" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_stat1_lbl); ?>" placeholder="Especialidades Médicas">
																</div>
															</div>
														</div>
														<!-- Stat 2 -->
														<div class="col-6">
															<div class="p-2 border rounded bg-body-tertiary">
																<span class="badge bg-secondary mb-1">Métrica 2</span>
																<div class="mb-1">
																	<label class="form-label extra-small fw-semibold mb-1">Ícone</label>
																	<div class="input-group input-group-sm pronto-icon-picker-group">
																		<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($home_about_stat2_icon ?: 'fas fa-icons'); ?>"></i></span>
																		<input type="text" name="home_about_stat2_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($home_about_stat2_icon); ?>" placeholder="fas fa-hospital-user" autocomplete="off">
																		<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
																	</div>
																</div>
																<div class="mb-1">
																	<label class="form-label extra-small fw-semibold mb-0">Número / Valor</label>
																	<input type="text" name="home_about_stat2_val" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_stat2_val); ?>" placeholder="+10.000">
																</div>
																<div>
																	<label class="form-label extra-small fw-semibold mb-0">Rótulo</label>
																	<input type="text" name="home_about_stat2_lbl" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_stat2_lbl); ?>" placeholder="Pacientes Atendidos">
																</div>
															</div>
														</div>
														<!-- Stat 3 -->
														<div class="col-6">
															<div class="p-2 border rounded bg-body-tertiary">
																<span class="badge bg-secondary mb-1">Métrica 3</span>
																<div class="mb-1">
																	<label class="form-label extra-small fw-semibold mb-1">Ícone</label>
																	<div class="input-group input-group-sm pronto-icon-picker-group">
																		<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($home_about_stat3_icon ?: 'fas fa-icons'); ?>"></i></span>
																		<input type="text" name="home_about_stat3_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($home_about_stat3_icon); ?>" placeholder="fas fa-star" autocomplete="off">
																		<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
																	</div>
																</div>
																<div class="mb-1">
																	<label class="form-label extra-small fw-semibold mb-0">Número / Valor</label>
																	<input type="text" name="home_about_stat3_val" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_stat3_val); ?>" placeholder="98.6%">
																</div>
																<div>
																	<label class="form-label extra-small fw-semibold mb-0">Rótulo</label>
																	<input type="text" name="home_about_stat3_lbl" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_stat3_lbl); ?>" placeholder="Satisfação Comprovada">
																</div>
															</div>
														</div>
														<!-- Stat 4 -->
														<div class="col-6">
															<div class="p-2 border rounded bg-body-tertiary">
																<span class="badge bg-secondary mb-1">Métrica 4</span>
																<div class="mb-1">
																	<label class="form-label extra-small fw-semibold mb-1">Ícone</label>
																	<div class="input-group input-group-sm pronto-icon-picker-group">
																		<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($home_about_stat4_icon ?: 'fas fa-icons'); ?>"></i></span>
																		<input type="text" name="home_about_stat4_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($home_about_stat4_icon); ?>" placeholder="fas fa-file-medical" autocomplete="off">
																		<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
																	</div>
																</div>
																<div class="mb-1">
																	<label class="form-label extra-small fw-semibold mb-0">Número / Valor</label>
																	<input type="text" name="home_about_stat4_val" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_stat4_val); ?>" placeholder="100%">
																</div>
																<div>
																	<label class="form-label extra-small fw-semibold mb-0">Rótulo</label>
																	<input type="text" name="home_about_stat4_lbl" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_stat4_lbl); ?>" placeholder="Laudos Digitais Ágeis">
																</div>
															</div>
														</div>
													</div>
												</div>

												<!-- Coluna Direita: Card Destaque da Unidade -->
												<div class="col-lg-6">
													<div class="p-3 border rounded-3 bg-body-tertiary h-100">
														<h6 class="fw-bold text-success border-bottom pb-2 mb-3 small text-uppercase">
															<i class="bi bi-building-check me-1"></i> Card Destaque da Unidade (Lado Direito)
														</h6>
														<div class="row g-2 mb-3">
															<div class="col-md-5">
																<label class="form-label extra-small fw-semibold mb-1">Ícone do Cabeçalho</label>
																<div class="input-group input-group-sm pronto-icon-picker-group">
																	<span class="input-group-text pronto-icon-preview" title="Pré-visualização (clique para escolher)"><i class="<?= htmlspecialchars($home_about_card_icon ?: 'fas fa-icons'); ?>"></i></span>
																	<input type="text" name="home_about_card_icon" class="form-control form-control-sm pronto-icon-input" value="<?= htmlspecialchars($home_about_card_icon); ?>" placeholder="fas fa-clinic-medical" autocomplete="off">
																	<button type="button" class="btn btn-outline-primary btn-sm btn-open-icon-picker" title="Escolher Ícone"><i class="bi bi-grid-3x3-gap-fill me-1"></i> Escolher</button>
																</div>
															</div>
															<div class="col-md-8">
																<label class="form-label extra-small fw-semibold mb-0">Título da Unidade</label>
																<input type="text" name="home_about_card_title" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_card_title); ?>" placeholder="Centro Integrado Pronto Saúde">
															</div>
															<div class="col-12">
																<label class="form-label extra-small fw-semibold mb-0">Subtítulo / Bairro / Cidade</label>
																<input type="text" name="home_about_card_subtitle" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_card_subtitle); ?>" placeholder="Gardênia Azul • Jacarepaguá • RJ">
															</div>
														</div>

														<label class="form-label extra-small fw-bold text-uppercase text-body-secondary mb-2">4 Tópicos com Checkmark Verde</label>
														<div class="mb-2">
															<input type="text" name="home_about_card_item1" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_card_item1); ?>" placeholder="Tópico 1...">
														</div>
														<div class="mb-2">
															<input type="text" name="home_about_card_item2" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_card_item2); ?>" placeholder="Tópico 2...">
														</div>
														<div class="mb-2">
															<input type="text" name="home_about_card_item3" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_card_item3); ?>" placeholder="Tópico 3...">
														</div>
														<div class="mb-3">
															<input type="text" name="home_about_card_item4" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_card_item4); ?>" placeholder="Tópico 4...">
														</div>

														<h6 class="fw-bold text-body-secondary border-top pt-2 mb-2 small text-uppercase">
															<i class="bi bi-link-45deg text-primary me-1"></i> Botões de Ação do Card
														</h6>
														<div class="row g-2">
															<div class="col-md-6">
																<label class="form-label extra-small fw-semibold mb-0">Texto Botão 1</label>
																<input type="text" name="home_about_btn1_text" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_btn1_text); ?>" placeholder="Conheça Nossa História">
															</div>
															<div class="col-md-6">
																<label class="form-label extra-small fw-semibold mb-0">Link / Destino Botão 1</label>
																<input type="text" name="home_about_btn1_url" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_btn1_url); ?>" placeholder="page/sobre">
															</div>
															<div class="col-md-6">
																<label class="form-label extra-small fw-semibold mb-0">Texto Botão 2</label>
																<input type="text" name="home_about_btn2_text" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_btn2_text); ?>" placeholder="Falar com Atendente">
															</div>
															<div class="col-md-6">
																<label class="form-label extra-small fw-semibold mb-0">Link / Destino Botão 2 (ou vazio p/ WhatsApp)</label>
																<input type="text" name="home_about_btn2_url" class="form-control form-control-sm" value="<?= htmlspecialchars($home_about_btn2_url); ?>" placeholder="Ex: https://wa.me/...">
															</div>
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>
								</div>

								<!-- 1. Serviços -->
								<div class="col-md-6 col-xl-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary d-flex align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-primary"><i class="bi bi-briefcase me-1"></i> Seção de Serviços</span>
											<div class="form-check form-switch m-0">
												<input class="form-check-input" type="checkbox" name="home_status_service" value="1" id="swService" <?= ($home_status_service == 1) ? 'checked' : ''; ?>>
											</div>
										</div>
										<div class="card-body">
											<div class="mb-2">
												<label class="form-label small fw-semibold text-body mb-1">Título</label>
												<input type="text" name="home_title_service" class="form-control form-control-sm" value="<?= htmlspecialchars($home_title_service); ?>">
											</div>
											<div class="mb-0">
												<label class="form-label small fw-semibold text-body mb-1">Subtítulo</label>
												<input type="text" name="home_subtitle_service" class="form-control form-control-sm" value="<?= htmlspecialchars($home_subtitle_service); ?>">
											</div>
										</div>
									</div>
								</div>

								<!-- 2. Departamentos / Especialidades -->
								<div class="col-md-6 col-xl-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary d-flex align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-primary"><i class="bi bi-hospital me-1"></i> Departamentos</span>
											<div class="form-check form-switch m-0">
												<input class="form-check-input" type="checkbox" name="home_status_department" value="1" id="swDept" <?= ($home_status_department == 1) ? 'checked' : ''; ?>>
											</div>
										</div>
										<div class="card-body">
											<div class="mb-2">
												<label class="form-label small fw-semibold text-body mb-1">Título</label>
												<input type="text" name="home_title_department" class="form-control form-control-sm" value="<?= htmlspecialchars($home_title_department); ?>">
											</div>
											<div class="mb-0">
												<label class="form-label small fw-semibold text-body mb-1">Subtítulo</label>
												<input type="text" name="home_subtitle_department" class="form-control form-control-sm" value="<?= htmlspecialchars($home_subtitle_department); ?>">
											</div>
										</div>
									</div>
								</div>

								<!-- 3. Médicos / Equipe -->
								<div class="col-md-6 col-xl-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary d-flex align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-primary"><i class="bi bi-person-badge me-1"></i> Equipe Médica</span>
											<div class="form-check form-switch m-0">
												<input class="form-check-input" type="checkbox" name="home_status_doctor" value="1" id="swDoctor" <?= ($home_status_doctor == 1) ? 'checked' : ''; ?>>
											</div>
										</div>
										<div class="card-body">
											<div class="mb-2">
												<label class="form-label small fw-semibold text-body mb-1">Título</label>
												<input type="text" name="home_title_doctor" class="form-control form-control-sm" value="<?= htmlspecialchars($home_title_doctor); ?>">
											</div>
											<div class="mb-0">
												<label class="form-label small fw-semibold text-body mb-1">Subtítulo</label>
												<input type="text" name="home_subtitle_doctor" class="form-control form-control-sm" value="<?= htmlspecialchars($home_subtitle_doctor); ?>">
											</div>
										</div>
									</div>
								</div>

								<!-- 4. Planos & Preços -->
								<div class="col-md-6 col-xl-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary d-flex align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-primary"><i class="bi bi-tag me-1"></i> Planos & Preços</span>
											<div class="form-check form-switch m-0">
												<input class="form-check-input" type="checkbox" name="home_status_pricing" value="1" id="swPricing" <?= ($home_status_pricing == 1) ? 'checked' : ''; ?>>
											</div>
										</div>
										<div class="card-body">
											<div class="mb-2">
												<label class="form-label small fw-semibold text-body mb-1">Título</label>
												<input type="text" name="home_title_pricing" class="form-control form-control-sm" value="<?= htmlspecialchars($home_title_pricing); ?>">
											</div>
											<div class="mb-0">
												<label class="form-label small fw-semibold text-body mb-1">Subtítulo</label>
												<input type="text" name="home_subtitle_pricing" class="form-control form-control-sm" value="<?= htmlspecialchars($home_subtitle_pricing); ?>">
											</div>
										</div>
									</div>
								</div>

								<!-- 5. Depoimentos -->
								<div class="col-md-6 col-xl-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary d-flex align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-primary"><i class="bi bi-chat-quote me-1"></i> Depoimentos</span>
											<div class="form-check form-switch m-0">
												<input class="form-check-input" type="checkbox" name="home_status_testimonial" value="1" id="swTestimonial" <?= ($home_status_testimonial == 1) ? 'checked' : ''; ?>>
											</div>
										</div>
										<div class="card-body">
											<div class="mb-2">
												<label class="form-label small fw-semibold text-body mb-1">Título</label>
												<input type="text" name="home_title_testimonial" class="form-control form-control-sm" value="<?= htmlspecialchars($home_title_testimonial); ?>">
											</div>
											<div class="mb-0">
												<label class="form-label small fw-semibold text-body mb-1">Subtítulo</label>
												<input type="text" name="home_subtitle_testimonial" class="form-control form-control-sm" value="<?= htmlspecialchars($home_subtitle_testimonial); ?>">
											</div>
										</div>
									</div>
								</div>

								<!-- 6. Notícias Recentes -->
								<div class="col-md-6 col-xl-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary d-flex align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-primary"><i class="bi bi-newspaper me-1"></i> Blog & Notícias</span>
											<div class="form-check form-switch m-0">
												<input class="form-check-input" type="checkbox" name="home_status_news" value="1" id="swNews" <?= ($home_status_news == 1) ? 'checked' : ''; ?>>
											</div>
										</div>
										<div class="card-body">
											<div class="mb-2">
												<label class="form-label small fw-semibold text-body mb-1">Título</label>
												<input type="text" name="home_title_news" class="form-control form-control-sm" value="<?= htmlspecialchars($home_title_news); ?>">
											</div>
											<div class="mb-0">
												<label class="form-label small fw-semibold text-body mb-1">Subtítulo</label>
												<input type="text" name="home_subtitle_news" class="form-control form-control-sm" value="<?= htmlspecialchars($home_subtitle_news); ?>">
											</div>
										</div>
									</div>
								</div>

								<!-- 7. Parceiros -->
								<div class="col-md-6 col-xl-4">
									<div class="card border shadow-xs h-100">
										<div class="card-header bg-body-tertiary d-flex align-items-center justify-content-between py-2 px-3">
											<span class="fw-bold text-primary"><i class="bi bi-people me-1"></i> Convênios & Parceiros</span>
											<div class="form-check form-switch m-0">
												<input class="form-check-input" type="checkbox" name="home_status_partner" value="1" id="swPartner" <?= ($home_status_partner == 1) ? 'checked' : ''; ?>>
											</div>
										</div>
										<div class="card-body">
											<div class="mb-2">
												<label class="form-label small fw-semibold text-body mb-1">Título</label>
												<input type="text" name="home_title_partner" class="form-control form-control-sm" value="<?= htmlspecialchars($home_title_partner); ?>">
											</div>
											<div class="mb-0">
												<label class="form-label small fw-semibold text-body mb-1">Subtítulo</label>
												<input type="text" name="home_subtitle_partner" class="form-control form-control-sm" value="<?= htmlspecialchars($home_subtitle_partner); ?>">
											</div>
										</div>
									</div>
								</div>

							</div>

							<div class="mt-4">
								<button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 shadow-sm" name="form7">
									<i class="bi bi-check-circle-fill"></i> Salvar Todas as Seções da Home
								</button>
							</div>
						</form>
					</div>

					<!-- ========================================================
					     ABA 8: CORES & IDENTIDADE VISUAL
					     ======================================================== -->
					<div class="tab-pane fade <?= ($active_tab == 'tab_8') ? 'show active' : ''; ?>" id="tab_8" role="tabpanel" aria-labelledby="tab8-btn">
						<form action="" method="post">
							<input type="hidden" name="active_tab" value="tab_8">

							<!-- Seção: Ativação do Tema Dark/Light no Site Público -->
							<div class="card border mb-4 shadow-xs">
								<div class="card-header bg-body-tertiary d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3">
									<span class="fw-bold text-primary"><i class="bi bi-moon-stars-fill me-2"></i> Tema Dark / Light no Site Público (Visitantes)</span>
									<span class="badge <?= ($frontend_dark_mode_status == 1) ? 'bg-success' : 'bg-secondary'; ?> px-3 py-1">
										<?= ($frontend_dark_mode_status == 1) ? '<i class="bi bi-check-circle-fill me-1"></i> Alternador Ativo no Site' : '<i class="bi bi-slash-circle me-1"></i> Desativado (Apenas Claro)'; ?>
									</span>
								</div>
								<div class="card-body">
									<p class="text-body-secondary small mb-3">
										Controle se os visitantes do portal público podem alternar entre os modos <strong>Claro</strong> e <strong>Escuro</strong>.
										Quando desativado, o site público fica fixado exclusivamente no Modo Claro padrão e os botões de alternância no cabeçalho e menu móvel são ocultados.
									</p>

									<div class="form-check form-switch form-switch-md mb-2">
										<input class="form-check-input" type="checkbox" name="frontend_dark_mode_status" id="frontend_dark_mode_status" value="1" <?= ($frontend_dark_mode_status == 1) ? 'checked' : ''; ?>>
										<label class="form-check-label fw-semibold" for="frontend_dark_mode_status">
											<?= ($frontend_dark_mode_status == 1) ? '<span class="text-success fw-bold">Permitir Alternância de Tema no Site Público</span>' : '<span class="text-body-secondary">Alternador Desativado (Fixo no Modo Claro)</span>'; ?>
										</label>
									</div>

									<div class="alert alert-light border mt-3 mb-0 py-2 px-3 d-flex align-items-center gap-2">
										<i class="bi bi-shield-check text-success fs-5"></i>
										<span class="small text-body-secondary">
											<strong>Independência de Temas:</strong> O tema do site público é 100% isolado do Painel Administrativo. As preferências escolhidas por administradores dentro do painel não trocam o tema dos visitantes no site público.
										</span>
									</div>
								</div>
							</div>

							<div class="row g-4">
								<div class="col-lg-6">
									<label class="form-label fw-bold text-body mb-2">Cor Principal do Site (Hexadecimal)</label>
									<div class="input-group input-group-lg mb-3">
										<span class="input-group-text bg-body-secondary"><i class="bi bi-eyedropper text-primary"></i></span>
										<input type="text" name="color" id="siteColorInput" class="form-control jscolor" value="<?= htmlspecialchars($color); ?>">
									</div>

									<label class="form-label small fw-semibold text-body mb-2">Paletas Oficiais Recomendadas:</label>
									<div class="d-flex flex-wrap gap-2 mb-4">
										<button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill" onclick="setColorValue('0a6b74')">
											<span style="width:14px;height:14px;border-radius:50%;background:#0a6b74;display:inline-block;"></span> Teal Hospitalar (#0a6b74)
										</button>
										<button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill" onclick="setColorValue('10b981')">
											<span style="width:14px;height:14px;border-radius:50%;background:#10b981;display:inline-block;"></span> Verde Saúde (#10b981)
										</button>
										<button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill" onclick="setColorValue('0284c7')">
											<span style="width:14px;height:14px;border-radius:50%;background:#0284c7;display:inline-block;"></span> Azul Clínico (#0284c7)
										</button>
										<button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill" onclick="setColorValue('06b6d4')">
											<span style="width:14px;height:14px;border-radius:50%;background:#06b6d4;display:inline-block;"></span> Ciano Moderno (#06b6d4)
										</button>
										<button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill" onclick="setColorValue('7c3aed')">
											<span style="width:14px;height:14px;border-radius:50%;background:#7c3aed;display:inline-block;"></span> Púrpura Médica (#7c3aed)
										</button>
									</div>

									<button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 shadow-sm" name="form8">
										<i class="bi bi-check-circle-fill"></i> Salvar Cor Principal
									</button>
								</div>

								<div class="col-lg-6">
									<label class="form-label fw-bold text-body mb-2">Amostra Visual no Portal</label>
									<div class="p-4 border rounded-3 bg-body-tertiary text-center shadow-xs">
										<div class="p-3 text-white rounded-3 mb-3 fw-bold shadow-sm" id="colorBannerPreview" style="background-color: #<?= htmlspecialchars($color); ?>;">
											<i class="bi bi-shield-plus fs-2 d-block mb-1"></i>
											Pronto Saúde • Medicina & Diagnóstico
										</div>
										<button type="button" class="btn text-white px-4 py-2 fw-semibold shadow-sm rounded-pill" id="colorBtnPreview" style="background-color: #<?= htmlspecialchars($color); ?>;">
											Botão de Ação Primária
										</button>
									</div>
								</div>
							</div>
						</form>
					</div>

					<!-- ========================================================
					     ABA 9: PRELOADER DE INICIALIZAÇÃO (PERSONALIZÁVEL)
					     ======================================================== -->
					<?php
					$pl_catalog = function_exists('pronto_get_preloader_catalog') ? pronto_get_preloader_catalog() : [];
					$pl_themes  = function_exists('pronto_get_preloader_themes') ? pronto_get_preloader_themes() : [];
					if (function_exists('pronto_get_preloader_styles')) {
						echo pronto_get_preloader_styles();
					}
					?>
					<style>
					.ps-pl-preview-box {
						position: relative;
						min-height: 290px;
						border-radius: 14px;
						display: flex;
						align-items: center;
						justify-content: center;
						overflow: hidden;
						background: var(--ps-pl-bg, #ffffff);
						border: 1px solid var(--bs-border-color, rgba(148,163,184,0.28));
						transition: background 0.28s ease;
						--ps-pl-accent: <?= htmlspecialchars($preloader_accent_color, ENT_QUOTES, 'UTF-8'); ?>;
						--ps-pl-sec: #10b981;
						--ps-pl-dur: 1s;
					}
					.ps-pl-style-option {
						position: relative;
						cursor: pointer;
						border-radius: 12px;
						border: 1.5px solid var(--bs-border-color, rgba(148,163,184,0.25));
						background: var(--bs-body-bg);
						padding: 12px 10px;
						transition: all 0.2s ease;
						height: 100%;
						display: flex;
						flex-direction: column;
						align-items: center;
						text-align: center;
					}
					.ps-pl-style-option:hover {
						border-color: var(--ps-pl-preview-color, #0a6b74);
						transform: translateY(-2px);
						box-shadow: 0 6px 16px rgba(10, 107, 116, 0.12);
					}
					.ps-pl-style-radio:checked + .ps-pl-style-option {
						border-color: var(--ps-pl-preview-color, #0a6b74);
						background: rgba(10, 107, 116, 0.08);
						box-shadow: 0 0 0 3px rgba(10, 107, 116, 0.16);
					}
					.ps-pl-mini-stage {
						width: 84px;
						height: 62px;
						display: flex;
						align-items: center;
						justify-content: center;
						overflow: hidden;
						margin-bottom: 8px;
						--ps-pl-accent: <?= htmlspecialchars($preloader_accent_color, ENT_QUOTES, 'UTF-8'); ?>;
						--ps-pl-sec: #10b981;
						--ps-pl-dur: 1s;
					}
					.ps-pl-mini-stage > .ps-pl-shape {
						transform: scale(0.58);
						transform-origin: center;
					}
					.ps-pl-swatch {
						width: 28px;
						height: 28px;
						border-radius: 50%;
						border: 2px solid var(--bs-body-bg);
						box-shadow: 0 0 0 1px var(--bs-border-color);
						cursor: pointer;
						transition: transform 0.15s ease;
					}
					.ps-pl-swatch:hover { transform: scale(1.12); }
					</style>

					<div class="tab-pane fade <?= ($active_tab == 'tab_9') ? 'show active' : ''; ?>" id="tab_9" role="tabpanel" aria-labelledby="tab9-btn">
						<form action="" method="post" id="formPreloaderSettings" data-ajax="true" data-no-spa="true" class="no-spa">
							<input type="hidden" name="active_tab" value="tab_9">
							<input type="hidden" name="BtnPreloader" value="1">

							<div class="row g-4 align-items-start">
								<!-- Coluna de Controles -->
								<div class="col-lg-7">
									<!-- Card 1: Ambientes Ativos -->
									<div class="card border shadow-xs mb-4">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary d-flex align-items-center justify-content-between">
											<span><i class="bi bi-toggles me-1"></i> Onde o Preloader Deve Aparecer</span>
											<span class="badge bg-primary-subtle text-primary rounded-pill">Site &amp; Painel</span>
										</div>
										<div class="card-body">
											<div class="row g-3">
												<div class="col-md-6">
													<div class="p-3 rounded-3 border bg-body-tertiary h-100 d-flex align-items-center justify-content-between gap-2">
														<div>
															<div class="fw-bold text-body"><i class="bi bi-globe2 me-1 text-primary"></i> Site Público</div>
															<div class="small text-body-secondary">Tela inicial de abertura do portal para visitantes.</div>
														</div>
														<div class="form-check form-switch m-0">
															<input class="form-check-input" type="checkbox" role="switch" id="pl_site_switch" name="preloader" value="1" <?= ($preloader == 1) ? 'checked' : ''; ?> style="width: 2.75em; height: 1.45em; cursor: pointer;">
														</div>
													</div>
												</div>
												<div class="col-md-6">
													<div class="p-3 rounded-3 border bg-body-tertiary h-100 d-flex align-items-center justify-content-between gap-2">
														<div>
															<div class="fw-bold text-body"><i class="bi bi-speedometer2 me-1 text-success"></i> Painel Administrativo</div>
															<div class="small text-body-secondary">Carregamento completo (F5/login), sem travar trocas SPA.</div>
														</div>
														<div class="form-check form-switch m-0">
															<input class="form-check-input" type="checkbox" role="switch" id="pl_admin_switch" name="preloader_admin" value="1" <?= ($preloader_admin == 1) ? 'checked' : ''; ?> style="width: 2.75em; height: 1.45em; cursor: pointer;">
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>

									<!-- Card 2: Catálogo de Animações e Formas -->
									<div class="card border shadow-xs mb-4">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary d-flex align-items-center justify-content-between">
											<span><i class="bi bi-stars me-1"></i> Forma &amp; Animação do Preloader</span>
											<span class="small text-body-secondary fw-normal"><?= count($pl_catalog); ?> estilos disponíveis</span>
										</div>
										<div class="card-body">
											<div class="row g-2" id="plStyleGrid">
												<?php foreach ($pl_catalog as $styleKey => $styleMeta):
													$isChecked = ($preloader_style === $styleKey);
													$radioId   = 'pl_style_' . $styleKey;
												?>
												<div class="col-6 col-md-4 col-xl-3">
													<input type="radio" class="btn-check ps-pl-style-radio" name="preloader_style" id="<?= htmlspecialchars($radioId); ?>" value="<?= htmlspecialchars($styleKey); ?>" <?= $isChecked ? 'checked' : ''; ?> autocomplete="off">
													<label class="ps-pl-style-option w-100" for="<?= htmlspecialchars($radioId); ?>">
														<div class="ps-pl-mini-stage">
															<?= function_exists('pronto_render_preloader_shape') ? pronto_render_preloader_shape($styleKey) : ''; ?>
														</div>
														<div class="fw-bold small text-body mb-1" style="line-height: 1.2;"><?= htmlspecialchars($styleMeta['label']); ?></div>
														<div class="text-body-secondary" style="font-size: 0.7rem; line-height: 1.25;"><?= htmlspecialchars($styleMeta['desc']); ?></div>
													</label>
													<template data-pl-shape-tpl="<?= htmlspecialchars($styleKey); ?>">
														<?= function_exists('pronto_render_preloader_shape') ? pronto_render_preloader_shape($styleKey) : ''; ?>
													</template>
												</div>
												<?php endforeach; ?>
											</div>
										</div>
									</div>

									<!-- Card 3: Padrão Visual, Velocidade e Textos -->
									<div class="card border shadow-xs">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary">
											<i class="bi bi-palette2 me-1"></i> Padrão de Aparência, Cor &amp; Textos
										</div>
										<div class="card-body">
											<div class="row g-3">
												<div class="col-md-6">
													<label class="form-label fw-semibold small" for="pl_theme_select">Padrão de Fundo / Aparência</label>
													<select name="preloader_theme" id="pl_theme_select" class="form-select">
														<?php foreach ($pl_themes as $tKey => $tLabel): ?>
														<option value="<?= htmlspecialchars($tKey); ?>" <?= ($preloader_theme === $tKey) ? 'selected' : ''; ?>>
															<?= htmlspecialchars($tLabel); ?>
														</option>
														<?php endforeach; ?>
													</select>
												</div>

												<div class="col-md-6">
													<label class="form-label fw-semibold small" for="pl_accent_picker">Cor Principal da Animação</label>
													<div class="d-flex align-items-center gap-2 flex-wrap">
														<input type="color" id="pl_accent_picker" name="preloader_accent_color" class="form-control form-control-color no-mask" value="<?= htmlspecialchars($preloader_accent_color); ?>" title="Escolher cor da animação">
														<input type="text" id="pl_accent_hex" class="form-control form-control-sm no-mask font-monospace" value="<?= htmlspecialchars($preloader_accent_color); ?>" maxlength="7" style="width: 92px;" readonly>
														<div class="d-flex align-items-center gap-1 ms-auto">
															<button type="button" class="ps-pl-swatch" data-pl-color="#0a6b74" style="background:#0a6b74;" title="Teal Pronto Saúde"></button>
															<button type="button" class="ps-pl-swatch" data-pl-color="#10b981" style="background:#10b981;" title="Verde Esmeralda"></button>
															<button type="button" class="ps-pl-swatch" data-pl-color="#0ea5e9" style="background:#0ea5e9;" title="Azul Clínico"></button>
															<button type="button" class="ps-pl-swatch" data-pl-color="#6366f1" style="background:#6366f1;" title="Índigo"></button>
															<button type="button" class="ps-pl-swatch" data-pl-color="#e11d48" style="background:#e11d48;" title="Cardio Rubi"></button>
														</div>
													</div>
												</div>

												<div class="col-md-6">
													<label class="form-label fw-semibold small" for="pl_speed_select">Velocidade da Animação</label>
													<select name="preloader_speed" id="pl_speed_select" class="form-select">
														<option value="fast" <?= ($preloader_speed === 'fast') ? 'selected' : ''; ?>>Rápida (0.65s)</option>
														<option value="normal" <?= ($preloader_speed === 'normal') ? 'selected' : ''; ?>>Normal / Fluida (1.0s)</option>
														<option value="slow" <?= ($preloader_speed === 'slow') ? 'selected' : ''; ?>>Suave / Lenta (1.5s)</option>
													</select>
												</div>

												<div class="col-md-6">
													<label class="form-label fw-semibold small" for="pl_timeout_select">Tempo Mínimo de Exibição</label>
													<select name="preloader_timeout_ms" id="pl_timeout_select" class="form-select">
														<option value="0" <?= ((int)$preloader_timeout_ms === 0) ? 'selected' : ''; ?>>Imediato (apenas até carregar DOM)</option>
														<option value="200" <?= ((int)$preloader_timeout_ms === 200) ? 'selected' : ''; ?>>Ultra rápido (200 ms)</option>
														<option value="350" <?= ((int)$preloader_timeout_ms === 350) ? 'selected' : ''; ?>>Padrão equilibrado (350 ms)</option>
														<option value="600" <?= ((int)$preloader_timeout_ms === 600) ? 'selected' : ''; ?>>Suave (600 ms)</option>
														<option value="1000" <?= ((int)$preloader_timeout_ms === 1000) ? 'selected' : ''; ?>>Destaque institucional (1.0 s)</option>
														<option value="1500" <?= ((int)$preloader_timeout_ms === 1500) ? 'selected' : ''; ?>>Longo (1.5 s)</option>
													</select>
												</div>

												<div class="col-12">
													<div class="form-check form-switch mb-2">
														<input class="form-check-input" type="checkbox" role="switch" id="pl_show_text_switch" name="preloader_show_text" value="1" <?= ($preloader_show_text == 1) ? 'checked' : ''; ?>>
														<label class="form-check-label fw-semibold small" for="pl_show_text_switch">
															Exibir Título e Mensagem Institucional abaixo da animação
														</label>
													</div>
												</div>

												<div class="col-md-5 pl-text-fields-wrap">
													<label class="form-label fw-semibold small" for="pl_title_input">Título Principal</label>
													<input type="text" class="form-control no-mask" id="pl_title_input" name="preloader_title" maxlength="80" value="<?= htmlspecialchars($preloader_title); ?>" placeholder="Pronto Saúde">
												</div>

												<div class="col-md-7 pl-text-fields-wrap">
													<label class="form-label fw-semibold small" for="pl_sub_input">Subtítulo / Frase de Apoio</label>
													<input type="text" class="form-control no-mask" id="pl_sub_input" name="preloader_subtitle" maxlength="150" value="<?= htmlspecialchars($preloader_subtitle); ?>" placeholder="Cuidando de você com excelência...">
												</div>
											</div>
										</div>
									</div>
								</div>

								<!-- Coluna de Preview em Tempo Real + Ações -->
								<div class="col-lg-5" style="position: sticky; top: 82px;">
									<div class="card border shadow-xs">
										<div class="card-header bg-body-tertiary py-2 px-3 fw-bold text-primary d-flex align-items-center justify-content-between">
											<span><i class="bi bi-eye-fill me-1"></i> Pré-visualização em Tempo Real</span>
											<button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" id="btnTestPlFullscreen">
												<i class="bi bi-arrows-fullscreen me-1"></i> Simular Tela Cheia
											</button>
										</div>
										<div class="card-body">
											<div id="plLivePreviewBox"
											     class="ps-pl-preview-box shadow-inner"
											     data-pl-theme="<?= htmlspecialchars($preloader_theme); ?>"
											     data-pl-speed="<?= htmlspecialchars($preloader_speed); ?>"
											     style="--ps-pl-accent: <?= htmlspecialchars($preloader_accent_color); ?>;">
												<div class="ps-pl-inner">
													<div id="plPreviewShapeSlot">
														<?= function_exists('pronto_render_preloader_shape') ? pronto_render_preloader_shape($preloader_style) : ''; ?>
													</div>
													<div class="ps-pl-brand" id="plPreviewBrandSlot" style="<?= ($preloader_show_text == 1) ? '' : 'display:none;'; ?>">
														<span class="ps-pl-title" id="plPreviewTitleSlot"><?= htmlspecialchars($preloader_title); ?></span>
														<span class="ps-pl-sub" id="plPreviewSubSlot"><?= htmlspecialchars($preloader_subtitle); ?></span>
													</div>
												</div>
											</div>

											<div class="alert alert-info border-0 bg-info-subtle text-info-emphasis small mt-3 mb-0 py-2 px-3">
												<i class="bi bi-info-circle-fill me-1"></i>
												Alterações refletem imediatamente no Site Público e no Painel Admin após salvar. No Admin, o preloader aparece apenas na abertura completa sem interromper a navegação AJAX.
											</div>

											<div class="d-grid gap-2 mt-3">
												<button type="submit" class="btn btn-primary btn-lg d-inline-flex align-items-center justify-content-center gap-2 shadow-sm" name="BtnPreloader" id="btnSavePreloaderAjax">
													<i class="bi bi-check-circle-fill"></i> Salvar Configurações do Preloader
												</button>
												<button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center gap-1" id="btnResetPreloaderDefault">
													<i class="bi bi-arrow-counterclockwise"></i> Restaurar Padrão Pronto Saúde
												</button>
											</div>
										</div>
									</div>
								</div>
							</div>
						</form>
					</div>

					<!-- ========================================================
					     ABA 10: GOOGLE reCAPTCHA
					     ======================================================== -->
					<div class="tab-pane fade <?= ($active_tab == 'tab_10') ? 'show active' : ''; ?>" id="tab_10" role="tabpanel" aria-labelledby="tab10-btn">
						<form action="" method="post">
							<input type="hidden" name="active_tab" value="tab_10">

							<div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
								<h5 class="fw-bold text-primary mb-0">
									<i class="bi bi-shield-lock-fill me-2"></i> Proteção contra Robôs & Spam (Google reCAPTCHA v2 / v3)
								</h5>
								<span class="badge <?= ($recaptcha_status == 1) ? 'bg-success' : 'bg-secondary'; ?> px-3 py-2 fs-6">
									<?= ($recaptcha_status == 1) ? '<i class="bi bi-check-circle-fill me-1"></i> Ativo no Portal' : '<i class="bi bi-pause-circle-fill me-1"></i> Desativado'; ?>
								</span>
							</div>

							<div class="alert alert-info d-flex align-items-center gap-3 mb-4 rounded-3 border-0 shadow-sm" style="background: rgba(13, 202, 240, 0.12); color: #055160;">
								<i class="bi bi-info-circle-fill fs-3 text-info"></i>
								<div class="small">
									O <strong>Google reCAPTCHA</strong> previne ataques de robôs e envio em massa de spam em formulários públicos (Contato, Mensagens, etc).<br>
									Para obter gratuitamente suas chaves, acesse o console oficial do <a href="https://www.google.com/recaptcha/admin" target="_blank" rel="noopener noreferrer" class="fw-bold text-decoration-underline text-info-emphasis">Google reCAPTCHA Admin</a>.
								</div>
							</div>

							<div class="row mb-4 align-items-center">
								<label class="col-sm-3 col-lg-2 col-form-label fw-bold">Status do reCAPTCHA:</label>
								<div class="col-sm-9 col-lg-6">
									<div class="form-check form-switch form-switch-md">
										<input class="form-check-input" type="checkbox" name="recaptcha_status" id="recaptcha_status" value="1" <?= ($recaptcha_status == 1) ? 'checked' : ''; ?>>
										<label class="form-check-label fw-semibold" for="recaptcha_status">
											<?= ($recaptcha_status == 1) ? '<span class="text-success fw-bold">Ativado nos Formulários</span>' : '<span class="text-body-secondary">Desativado</span>'; ?>
										</label>
									</div>
									<small class="text-body-secondary d-block mt-1">Ao desativar, os formulários públicos funcionarão normalmente sem exigir desafio de captcha.</small>
								</div>
							</div>

							<div class="row mb-3">
								<label for="recaptcha_site_key" class="col-sm-3 col-lg-2 col-form-label fw-bold">Chave do Site (Site Key):</label>
								<div class="col-sm-9 col-lg-6">
									<div class="input-group">
										<span class="input-group-text bg-body-secondary"><i class="bi bi-key-fill text-primary"></i></span>
										<input type="text" name="recaptcha_site_key" id="recaptcha_site_key" class="form-control" value="<?= htmlspecialchars($recaptcha_site_key); ?>" placeholder="Ex: 6LdXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX">
									</div>
									<small class="text-body-secondary">Chave pública utilizada para carregar e renderizar o widget no site público.</small>
								</div>
							</div>

							<div class="row mb-4">
								<label for="recaptcha_secret_key" class="col-sm-3 col-lg-2 col-form-label fw-bold">Chave Secreta (Secret Key):</label>
								<div class="col-sm-9 col-lg-6">
									<div class="input-group">
										<span class="input-group-text bg-body-secondary"><i class="bi bi-shield-fill-check text-success"></i></span>
										<input type="password" name="recaptcha_secret_key" id="recaptcha_secret_key" class="form-control" value="<?= htmlspecialchars($recaptcha_secret_key); ?>" placeholder="Ex: 6LdYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYY">
										<button class="btn btn-outline-secondary" type="button" onclick="const f=document.getElementById('recaptcha_secret_key'); f.type = (f.type==='password')?'text':'password'; this.querySelector('i').classList.toggle('bi-eye'); this.querySelector('i').classList.toggle('bi-eye-slash');">
											<i class="bi bi-eye"></i>
										</button>
									</div>
									<small class="text-body-secondary">Chave privada utilizada pelo backend para validar as respostas com a API do Google.</small>
								</div>
							</div>

							<div class="row">
								<div class="col-sm-9 offset-sm-3 offset-lg-2">
									<button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 shadow-sm" name="form_recaptcha">
										<i class="bi bi-check-circle-fill"></i> Salvar Configurações do reCAPTCHA
									</button>
								</div>
							</div>
						</form>
					</div>

				</div><!-- /.tab-content -->
			</div><!-- /.card-body -->
		</div><!-- /.card -->

	</div><!-- /.container-fluid -->
</div><!-- /.app-content -->

<!-- Estilos específicos e script síncrono para abas e interatividade -->
<style>
.ps-tabs-scrollable {
	display: flex;
	flex-wrap: nowrap;
	overflow-x: auto;
	overflow-y: hidden;
	-webkit-overflow-scrolling: touch;
	scrollbar-width: thin;
	gap: 4px;
	padding: 4px 8px 0 8px;
}
.ps-tabs-scrollable .nav-link {
	white-space: nowrap;
	flex-shrink: 0;
	border: none;
	border-radius: 8px 8px 0 0;
	padding: 10px 16px;
	font-weight: 600;
	font-size: 0.92rem;
	color: var(--bs-body-color);
	transition: all 0.2s ease;
	border-bottom: 3px solid transparent;
}
.ps-tabs-scrollable .nav-link:hover {
	color: var(--ps-primary, #0a6b74);
	background: rgba(10, 107, 116, 0.05);
}
.ps-tabs-scrollable .nav-link.active {
	color: var(--ps-primary, #0a6b74) !important;
	background-color: var(--bs-card-bg) !important;
	border-bottom: 3px solid var(--ps-primary, #0a6b74) !important;
	box-shadow: 0 -2px 8px rgba(0,0,0,0.04);
}
@keyframes pulse {
	0% { transform: scale(0.95); opacity: 0.8; }
	50% { transform: scale(1.05); opacity: 1; }
	100% { transform: scale(0.95); opacity: 0.8; }
}
</style>

<script>
(function() {
	// Função auxiliar de cores
	window.setColorValue = function(hex) {
		const input = document.getElementById('siteColorInput');
		if(input) {
			input.value = hex;
			if(input.jscolor) {
				input.jscolor.fromString(hex);
			}
			const banner = document.getElementById('colorBannerPreview');
			const btn = document.getElementById('colorBtnPreview');
			if(banner) banner.style.backgroundColor = '#' + hex;
			if(btn) btn.style.backgroundColor = '#' + hex;
		}
	};

	// Contadores e Preview do SEO
	const titleInput = document.getElementById('metaTitleInput');
	const descInput = document.getElementById('metaDescInput');
	const serpTitle = document.getElementById('serpTitlePreview');
	const serpDesc = document.getElementById('serpDescPreview');
	const socialTitle = document.getElementById('socialTitlePreviewHome');
	const socialDesc = document.getElementById('socialDescPreviewHome');
	const titleCount = document.getElementById('titleCharCount');
	const descCount = document.getElementById('descCharCount');
	const ogFileInput = document.getElementById('ogImageFileInputHome');
	const ogImgElem = document.getElementById('ogImagePreviewHome');

	function updateSEOPreview() {
		const titleVal = titleInput ? (titleInput.value.trim() || 'Pronto Saúde • Cuidados Médicos e Especialidades') : '';
		const descVal = descInput ? (descInput.value.trim() || 'Clínica médica moderna com especialidades integradas, agendamento de consultas e exames rápidos.') : '';

		if(titleInput && serpTitle && titleCount) {
			const len = titleInput.value.length;
			titleCount.textContent = len + ' / 60';
			titleCount.className = len > 60 ? 'small text-danger fw-bold' : 'small text-body-secondary';
			serpTitle.textContent = titleVal;
		}
		if(socialTitle) socialTitle.textContent = titleVal;

		if(descInput && serpDesc && descCount) {
			const len = descInput.value.length;
			descCount.textContent = len + ' / 160';
			descCount.className = len > 160 ? 'small text-danger fw-bold' : 'small text-body-secondary';
			serpDesc.textContent = descVal;
		}
		if(socialDesc) socialDesc.textContent = descVal;
	}

	if(titleInput) titleInput.addEventListener('input', updateSEOPreview);
	if(descInput) descInput.addEventListener('input', updateSEOPreview);
	updateSEOPreview();

	// Preview instantâneo da Imagem Open Graph
	if(ogFileInput && ogImgElem) {
		ogFileInput.addEventListener('change', function() {
			const file = this.files && this.files[0];
			if(file) {
				const reader = new FileReader();
				reader.onload = function(e) {
					ogImgElem.src = e.target.result;
				};
				reader.readAsDataURL(file);
			}
		});
	}

	// Sincronização Síncrona e Definitiva de Abas integrada ao motor global SPA
	function activateTab(tabId) {
		if(!tabId) return;
		tabId = tabId.replace('#', '');
		const targetBtn = document.querySelector(`a[href="#${tabId}"], button[data-bs-target="#${tabId}"]`);
		if (targetBtn) {
			if (window.switchProntoTab) {
				window.switchProntoTab(targetBtn);
			}
			try {
				targetBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
			} catch(e) {}
		}
	}

	// Submissão assíncrona com AJAX para o Formulário de Seções da Home (form7)
	const form7 = document.querySelector('form button[name="form7"]')?.closest('form');
	if (form7) {
		form7.addEventListener('submit', function(e) {
			e.preventDefault();
			const btn = form7.querySelector('button[name="form7"]');
			const originalHtml = btn ? btn.innerHTML : '';
			if (btn) {
				btn.disabled = true;
				btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Salvando seções...';
			}

			const formData = new FormData(form7);
			formData.append('form7', '1');
			formData.append('is_ajax', '1');

			fetch('settings.php', {
				method: 'POST',
				body: formData,
				headers: {
					'X-Requested-With': 'XMLHttpRequest'
				}
			})
			.then(res => res.json())
			.then(data => {
				if (btn) {
					btn.disabled = false;
					btn.innerHTML = originalHtml;
				}
				if (data.status === 'success') {
					if (typeof toastr !== 'undefined') {
						toastr.success(data.message, 'Configurações Salvas');
					}
				} else {
					if (typeof toastr !== 'undefined') {
						toastr.error(data.message || 'Ocorreu um erro ao salvar as configurações.', 'Atenção');
					}
				}
			})
			.catch(err => {
				if (btn) {
					btn.disabled = false;
					btn.innerHTML = originalHtml;
				}
				if (typeof toastr !== 'undefined') {
					toastr.error('Erro de conexão com o servidor ao salvar as seções.', 'Falha de Conexão');
				}
			});
		});
	}

	// =========================================================================
	// ABA 9: PRELOADER PERSONALIZÁVEL - LIVE PREVIEW, SIMULADOR E AJAX
	// =========================================================================
	const formPreloader = document.getElementById('formPreloaderSettings');
	if (formPreloader) {
		const previewBox    = document.getElementById('plLivePreviewBox');
		const shapeSlot     = document.getElementById('plPreviewShapeSlot');
		const brandSlot     = document.getElementById('plPreviewBrandSlot');
		const titleSlot     = document.getElementById('plPreviewTitleSlot');
		const subSlot       = document.getElementById('plPreviewSubSlot');
		const themeSelect   = document.getElementById('pl_theme_select');
		const speedSelect   = document.getElementById('pl_speed_select');
		const accentPicker  = document.getElementById('pl_accent_picker');
		const accentHex     = document.getElementById('pl_accent_hex');
		const showTextSw    = document.getElementById('pl_show_text_switch');
		const titleInputPl  = document.getElementById('pl_title_input');
		const subInputPl    = document.getElementById('pl_sub_input');
		const btnSavePl     = document.getElementById('btnSavePreloaderAjax');
		const btnTestPl     = document.getElementById('btnTestPlFullscreen');
		const btnResetPl    = document.getElementById('btnResetPreloaderDefault');

		function syncPreloaderPreview() {
			if (!previewBox) return;
			const selectedStyle = formPreloader.querySelector('input[name="preloader_style"]:checked')?.value || 'hospital_pulse';
			const themeVal      = themeSelect ? themeSelect.value : 'auto';
			const speedVal      = speedSelect ? speedSelect.value : 'normal';
			const accentVal     = accentPicker ? accentPicker.value : '#0a6b74';
			const showTxt       = showTextSw ? showTextSw.checked : true;
			const titleTxt      = (titleInputPl && titleInputPl.value.trim()) ? titleInputPl.value.trim() : 'Pronto Saúde';
			const subTxt        = subInputPl ? subInputPl.value.trim() : '';

			previewBox.setAttribute('data-pl-theme', themeVal);
			previewBox.setAttribute('data-pl-speed', speedVal);
			previewBox.style.setProperty('--ps-pl-accent', accentVal);
			previewBox.style.setProperty('--ps-pl-preview-color', accentVal);
			if (accentHex) accentHex.value = accentVal;

			// Atualiza cor das miniaturas para refletir o Accent selecionado
			formPreloader.querySelectorAll('.ps-pl-mini-stage').forEach(function (st) {
				st.style.setProperty('--ps-pl-accent', accentVal);
			});
			formPreloader.querySelectorAll('.ps-pl-style-option').forEach(function (opt) {
				opt.style.setProperty('--ps-pl-preview-color', accentVal);
			});

			const tpl = formPreloader.querySelector('template[data-pl-shape-tpl="' + selectedStyle + '"]');
			if (tpl && shapeSlot) {
				shapeSlot.innerHTML = tpl.innerHTML;
			}

			if (brandSlot) brandSlot.style.display = showTxt ? '' : 'none';
			if (titleSlot) titleSlot.textContent = titleTxt;
			if (subSlot) {
				subSlot.textContent = subTxt;
				subSlot.style.display = subTxt !== '' ? '' : 'none';
			}
			formPreloader.querySelectorAll('.pl-text-fields-wrap input').forEach(function (inp) {
				inp.disabled = !showTxt;
			});
		}

		formPreloader.querySelectorAll('input[name="preloader_style"]').forEach(function (r) {
			r.addEventListener('change', syncPreloaderPreview);
		});
		if (themeSelect) themeSelect.addEventListener('change', syncPreloaderPreview);
		if (speedSelect) speedSelect.addEventListener('change', syncPreloaderPreview);
		if (accentPicker) accentPicker.addEventListener('input', syncPreloaderPreview);
		if (showTextSw) showTextSw.addEventListener('change', syncPreloaderPreview);
		if (titleInputPl) titleInputPl.addEventListener('input', syncPreloaderPreview);
		if (subInputPl) subInputPl.addEventListener('input', syncPreloaderPreview);

		formPreloader.querySelectorAll('.ps-pl-swatch').forEach(function (sw) {
			sw.addEventListener('click', function () {
				const c = this.getAttribute('data-pl-color');
				if (accentPicker && c) {
					accentPicker.value = c;
					syncPreloaderPreview();
				}
			});
		});

		if (btnTestPl && previewBox) {
			btnTestPl.addEventListener('click', function () {
				const existing = document.getElementById('psPlFullscreenTest');
				if (existing) existing.remove();

				const overlay = document.createElement('div');
				overlay.id = 'psPlFullscreenTest';
				overlay.className = 'ps-preloader-overlay';
				overlay.setAttribute('data-pl-theme', previewBox.getAttribute('data-pl-theme') || 'auto');
				overlay.setAttribute('data-pl-speed', previewBox.getAttribute('data-pl-speed') || 'normal');
				overlay.style.setProperty('--ps-pl-accent', accentPicker ? accentPicker.value : '#0a6b74');
				overlay.style.cursor = 'pointer';
				overlay.title = 'Clique em qualquer lugar para fechar a simulação';
				overlay.innerHTML = previewBox.innerHTML + '<div style="position:fixed;bottom:24px;left:50%;transform:translateX(-50%);font-size:12px;opacity:.72;background:rgba(0,0,0,.45);color:#fff;padding:6px 14px;border-radius:999px;">Simulação em tela cheia — clique para fechar</div>';

				const closeSim = function () {
					overlay.classList.add('ps-pl-hidden');
					setTimeout(function () {
						if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
					}, 380);
				};
				overlay.addEventListener('click', closeSim);
				document.body.appendChild(overlay);
				setTimeout(closeSim, 2600);
			});
		}

		function submitPreloaderAjax() {
			const origHtml = btnSavePl ? btnSavePl.innerHTML : '';
			if (btnSavePl) {
				btnSavePl.disabled = true;
				btnSavePl.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Salvando Preloader...';
			}

			// Garante envio mesmo com campos desabilitados quando show_text=off
			formPreloader.querySelectorAll('.pl-text-fields-wrap input').forEach(function (inp) {
				inp.dataset.wasDisabled = inp.disabled ? '1' : '0';
				inp.disabled = false;
			});

			const fd = new FormData(formPreloader);
			fd.append('save_preloader_ajax', '1');
			fd.append('is_ajax', '1');

			formPreloader.querySelectorAll('.pl-text-fields-wrap input').forEach(function (inp) {
				if (inp.dataset.wasDisabled === '1') inp.disabled = true;
			});

			fetch('settings.php', {
				method: 'POST',
				body: fd,
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			})
			.then(function (r) { return r.json(); })
			.then(function (data) {
				if (btnSavePl) {
					btnSavePl.disabled = false;
					btnSavePl.innerHTML = origHtml;
				}
				if (data && data.status === 'success') {
					if (typeof toastr !== 'undefined') {
						toastr.success(data.message, 'Preloader Atualizado');
					}
				} else {
					const errMsg = (data && data.message) ? data.message : 'Não foi possível salvar as configurações do preloader.';
					if (typeof Swal !== 'undefined') {
						Swal.fire({ icon: 'error', title: 'Erro ao Salvar', text: errMsg });
					} else if (typeof toastr !== 'undefined') {
						toastr.error(errMsg, 'Atenção');
					}
				}
			})
			.catch(function () {
				if (btnSavePl) {
					btnSavePl.disabled = false;
					btnSavePl.innerHTML = origHtml;
				}
				if (typeof Swal !== 'undefined') {
					Swal.fire({ icon: 'error', title: 'Falha de Conexão', text: 'Não foi possível comunicar com o servidor.' });
				} else if (typeof toastr !== 'undefined') {
					toastr.error('Erro de conexão ao salvar o preloader.', 'Falha de Conexão');
				}
			});
		}

		formPreloader.addEventListener('submit', function (e) {
			e.preventDefault();
			submitPreloaderAjax();
		});

		if (btnResetPl) {
			btnResetPl.addEventListener('click', function () {
				const doReset = function () {
					const siteSw  = document.getElementById('pl_site_switch');
					const adminSw = document.getElementById('pl_admin_switch');
					const defSty  = document.getElementById('pl_style_hospital_pulse');
					const tmOut   = document.getElementById('pl_timeout_select');
					if (siteSw) siteSw.checked = true;
					if (adminSw) adminSw.checked = false;
					if (defSty) defSty.checked = true;
					if (themeSelect) themeSelect.value = 'auto';
					if (speedSelect) speedSelect.value = 'normal';
					if (tmOut) tmOut.value = '350';
					if (accentPicker) accentPicker.value = '#0a6b74';
					if (showTextSw) showTextSw.checked = true;
					if (titleInputPl) titleInputPl.value = 'Pronto Saúde';
					if (subInputPl) subInputPl.value = 'Cuidando de você com excelência...';
					syncPreloaderPreview();
					submitPreloaderAjax();
				};

				if (typeof Swal !== 'undefined') {
					Swal.fire({
						icon: 'question',
						title: 'Restaurar padrão do Preloader?',
						text: 'Isso aplicará o estilo Pulso Hospitalar oficial, fundo automático e salvará agora.',
						showCancelButton: true,
						confirmButtonText: 'Sim, restaurar',
						cancelButtonText: 'Cancelar',
						confirmButtonColor: '#0a6b74'
					}).then(function (res) {
						if (res.isConfirmed) doReset();
					});
				} else {
					doReset();
				}
			});
		}

		syncPreloaderPreview();
	}

	// Ao carregar a página
	document.addEventListener('DOMContentLoaded', function() {
		const hash = window.location.hash;
		if(hash && hash.startsWith('#tab_')) {
			activateTab(hash);
		} else {
			const activePhpTab = '<?= $active_tab; ?>';
			if(activePhpTab) activateTab(activePhpTab);
		}
	});
})();
</script>

<?php require_once('footer.php'); ?>