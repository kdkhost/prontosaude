<?php
// As variáveis de settings já foram carregadas no header.php
$whats_raw = !empty($contact_phone) ? $contact_phone : '21985831464';
$whats_clean = preg_replace('/\D/', '', $whats_raw);
if (strlen($whats_clean) <= 11) {
    $whats_clean = '55' . $whats_clean;
}
?>

<!-- ==============================================================================
     RODAPÉ OFICIAL PRONTO SAÚDE (DARK SLATE HOSPITALAR & TOTALMENTE RESPONSIVO)
     ============================================================================== -->
<footer class="foco-footer">
    <div class="container">
        <div class="row g-4 justify-content-between">
            <!-- Coluna 1: Marca & Apresentação -->
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3 logo-on-dark">
                    <?php if(!empty($logo)): ?>
                        <img src="<?= BASE_URL; ?>assets/uploads/<?= $logo; ?>" alt="Pronto Saúde" height="42" class="ps-logo ps-logo-light">
                    <?php else: ?>
                        <h5 class="text-white fw-bold mb-0"><i class="fas fa-hospital-user me-2" style="color: var(--ps-accent);"></i> Pronto Saúde</h5>
                    <?php endif; ?>
                </div>
                <div class="small text-secondary mb-3 leading-relaxed">
                    <?= !empty($footer_about) ? $footer_about : 'Centro médico e odontológico completo, focado em medicina preventiva, exames de alta precisão e acolhimento familiar humanizado.'; ?>
                </div>
                <div class="d-flex gap-2">
                    <?php if(!empty($social_data)): ?>
                        <?php foreach ($social_data as $s_row): ?>
                            <?php if(!empty($s_row['social_url'])): 
                                $s_href = $s_row['social_url'];
                                if (function_exists('pronto_format_social_url')) {
                                    $s_href = pronto_format_social_url($s_row['social_name'] ?? '', $s_href);
                                }
                            ?>
                                <a href="<?= htmlspecialchars($s_href); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light rounded-circle" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center;">
                                    <i class="<?= $s_row['social_icon']; ?>"></i>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Coluna 2: Especialidades -->
            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="text-white fw-bold mb-3 foco-footer-title">Especialidades</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="<?= BASE_URL; ?>service/toxicologico">Exame Toxicológico</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>service/oftalmologia">Oftalmologia</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>service/pediatria">Pediatria</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>service/ginecologia">Ginecologia</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>service/usg">Ultrassonografia</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>servicos.php" style="color: var(--ps-accent); font-weight: 700;"><i class="fas fa-th-large me-1"></i> Ver Todas (16)</a></li>
                </ul>
            </div>

            <!-- Coluna 3: Links Rápidos -->
            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="text-white fw-bold mb-3 foco-footer-title">Links Rápidos</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="<?= BASE_URL; ?>#inicio">Início</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>#sobre">Sobre Nós</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>#planos">Cartão Fidelidade</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>doctor.php">Corpo Clínico</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>#faq">Dúvidas Frequentes</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL; ?>privacidade.php"><i class="fas fa-shield-alt me-1" style="color: var(--ps-secondary);"></i> Privacidade</a></li>
                </ul>
            </div>

            <!-- Coluna 4: Atendimento & Horários -->
            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-bold mb-3 foco-footer-title">Atendimento</h6>
                <div class="small text-secondary mb-2">
                    <i class="fas fa-map-marker-alt me-2" style="color: var(--ps-accent);"></i> <?= htmlspecialchars($contact_address ?: 'Gardênia Azul, Jacarepaguá, RJ'); ?>
                </div>
                <?php if(!empty($contact_phone)): ?>
                    <div class="small text-secondary mb-2">
                        <i class="fas fa-phone-alt me-2" style="color: var(--ps-accent);"></i> <?= htmlspecialchars($contact_phone); ?>
                    </div>
                <?php endif; ?>
                <div class="small text-secondary mb-0">
                    <i class="fas fa-clock me-2" style="color: var(--ps-accent);"></i> Seg a Sex: 07h às 19h | Sáb: 07h às 13h
                </div>
            </div>
        </div>

        <div class="foco-footer-bottom border-top border-secondary border-opacity-25 mt-4 pt-3 pb-2 text-secondary small">
            <div class="d-flex flex-column flex-lg-row align-items-center justify-content-between gap-2 text-center text-lg-start">
                <div>
                    <?= $footer_copyright ?: 'Copyright &copy; ' . date('Y') . '. Todos os Direitos Reservados.'; ?> &bull; <a href="<?= BASE_URL; ?>privacidade.php" class="text-secondary text-decoration-underline ms-1">Privacidade &amp; LGPD</a> &bull; <a href="<?= BASE_URL; ?>termos.php" class="text-secondary text-decoration-underline ms-1">Termos de Uso</a>
                </div>
                <div class="text-center text-lg-end">
                    <span>Desenvolvido por:  <a href="https://kdkhost.com.br" target="_blank" rel="noopener" class="text-white text-decoration-none fw-semibold">Marcelo Brad</a></span>
                    <span class="mx-1 text-secondary">&bull;</span>
                    <span>Hospedado por:  <a href="https://ethestrategias.com.br" target="_blank" rel="noopener" class="text-white text-decoration-none fw-semibold">Eth Estrategias</a></span>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- BOTÃO VOLTAR AO TOPO FLUTUANTE COM PROGRESSO DE ROLAGEM -->
<button type="button" id="btnVoltarAoTopo" class="btn-voltar-topo" aria-label="Voltar ao início da página" title="Voltar ao Topo">
    <svg class="scroll-progress-ring" width="38" height="38" viewBox="0 0 38 38" aria-hidden="true">
        <circle class="scroll-progress-bg" cx="19" cy="19" r="16.5"></circle>
        <circle class="scroll-progress-bar" cx="19" cy="19" r="16.5"></circle>
    </svg>
    <i class="fas fa-arrow-up"></i>
</button>

<!-- BOTÃO WHATSAPP FLUTUANTE MULTICANAIS PRONTO SAÚDE -->
<div class="foco-whatsapp-float">
    <!-- Card Pop-up Multicanais -->
    <div class="whatsapp-popup-card shadow-lg" id="popupSupportWhatsapp" role="dialog" aria-modal="true" aria-labelledby="txtSupportTitle">
        <div class="whatsapp-popup-header">
            <div>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 small" style="font-size: 0.7rem;">
                    <span class="android-pulse-dot me-1"></span> Online
                </span>
                <h6 class="fw-bold mb-0 mt-1" id="txtSupportTitle" style="font-size: 0.95rem;">Pronto Saúde • Atendimento</h6>
            </div>
            <button type="button" class="btn-android-close" id="btnCloseSupportPopup" aria-label="Fechar canais">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="whatsapp-popup-body">
            <p class="small text-muted mb-3" style="font-size: 0.8rem;">Selecione o canal para iniciar seu atendimento no WhatsApp:</p>

            <a href="https://wa.me/<?= $whats_clean; ?>?text=<?= urlencode('Olá! Gostaria de agendar uma consulta médica na Pronto Saúde.'); ?>" target="_blank" rel="noopener noreferrer" class="whatsapp-channel-btn">
                <i class="fas fa-calendar-check" style="color: var(--ps-primary); font-size: 1.1rem;"></i>
                <div>
                    <span class="d-block text-dark fw-bold">Consultas Médicas</span>
                    <small class="text-muted" style="font-size: 0.72rem;">Clínica geral, cardiologia, ginecologia e mais</small>
                </div>
            </a>

            <a href="https://wa.me/<?= $whats_clean; ?>?text=<?= urlencode('Olá! Gostaria de agendar exames laboratoriais / ultrassonografia na Pronto Saúde.'); ?>" target="_blank" rel="noopener noreferrer" class="whatsapp-channel-btn">
                <i class="fas fa-flask" style="color: var(--ps-primary); font-size: 1.1rem;"></i>
                <div>
                    <span class="d-block text-dark fw-bold">Exames &amp; Diagnósticos</span>
                    <small class="text-muted" style="font-size: 0.72rem;">Sangue, ultrassom e check-up com laudos ágeis</small>
                </div>
            </a>

            <a href="https://wa.me/<?= $whats_clean; ?>?text=<?= urlencode('Olá! Gostaria de agendar atendimento odontológico na Pronto Saúde.'); ?>" target="_blank" rel="noopener noreferrer" class="whatsapp-channel-btn">
                <i class="fas fa-tooth" style="color: var(--ps-primary); font-size: 1.1rem;"></i>
                <div>
                    <span class="d-block text-dark fw-bold">Centro Odontológico</span>
                    <small class="text-muted" style="font-size: 0.72rem;">Limpeza, profilaxia, próteses e restaurações</small>
                </div>
            </a>

            <a href="https://wa.me/<?= $whats_clean; ?>?text=<?= urlencode('Olá! Quero conhecer as vantagens do Cartão Fidelidade Pronto Saúde.'); ?>" target="_blank" rel="noopener noreferrer" class="whatsapp-channel-btn">
                <i class="fas fa-id-card" style="color: var(--ps-secondary); font-size: 1.1rem;"></i>
                <div>
                    <span class="d-block text-dark fw-bold">Cartão Fidelidade</span>
                    <small class="text-muted" style="font-size: 0.72rem;">Economize até 50% em consultas e exames</small>
                </div>
            </a>
        </div>
    </div>

    <!-- Botão Pulsante do WhatsApp -->
    <button type="button" class="btn-whatsapp-pulse" id="btnFocoWhatsappFloat" aria-label="Abrir canais de WhatsApp Pronto Saúde" title="Atendimento WhatsApp">
        <span class="whatsapp-pulse-ring"></span>
        <i class="fab fa-whatsapp"></i>
    </button>
</div>

<!-- Banner de Instalação do Aplicativo PWA (Pronto Saúde) -->
<?php if (($pwa_status ?? 0) == 1): ?>
    <?php require_once(__DIR__ . '/inc/pwa-install-banner.php'); ?>
<?php endif; ?>

<!-- Popup Promocional & Avisos da Clínica (Configurado no Admin) -->
<?php if (($popup_status ?? 0) == 1): ?>
    <?php require_once(__DIR__ . '/inc/popup-promocional.php'); ?>
<?php endif; ?>

<!-- ==============================================================================
     SCRIPTS MODERNOS BOOTSTRAP 5, JQUERY, TOASTR E SWEETALERT2
     ============================================================================== -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>

<?php if (($pwa_status ?? 0) == 1): ?>
<!-- Gerenciador do Aplicativo PWA e Instalação -->
<script src="<?= BASE_URL; ?>assets/js/pronto-pwa.js?v=<?= time(); ?>"></script>
<?php endif; ?>

<script>
// Controle Suave do Preloader Oficial
(function() {
    var preloader = document.getElementById('preloader');
    if (preloader) {
        var dismissPreloader = function() {
            if (preloader.classList.contains('ps-preloader-hidden')) return;
            preloader.classList.add('ps-preloader-hidden');
            setTimeout(function() {
                if (preloader && preloader.parentNode) {
                    preloader.parentNode.removeChild(preloader);
                }
            }, 450);
        };

        if (document.readyState === 'complete') {
            setTimeout(dismissPreloader, 350);
        } else {
            window.addEventListener('load', function() {
                setTimeout(dismissPreloader, 350);
            });
        }
        // Fallback de segurança: remove após 2.5s se algum asset externo atrasar
        setTimeout(dismissPreloader, 2500);
    }
})();

$(function () {
    // Inicialização global do Fancybox 5 para fotos e mídias
    if (typeof Fancybox !== 'undefined') {
        Fancybox.bind('[data-fancybox]', {
            Toolbar: {
                display: {
                    left: ['infobar'],
                    middle: [],
                    right: ['zoomIn', 'zoomOut', 'slideshow', 'fullscreen', 'thumbs', 'close']
                }
            },
            Thumbs: {
                autoStart: false
            }
        });
    }

    // Notificações Toastr Globais
    if (typeof toastr !== 'undefined') {
        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: "toast-top-right",
            timeOut: 4000
        };
    }

    // Inicialização do Carrossel de Notícias da Home (3 Notícias no Desktop, Loop e Autoplay Suave)
    if ($('.ps-home-news-carousel').length && typeof Swiper !== 'undefined') {
        var newsSlidesCount = $('.ps-home-news-carousel .swiper-slide').length;
        new Swiper('.ps-home-news-carousel', {
            slidesPerView: 1,
            spaceBetween: 20,
            loop: newsSlidesCount > 3,
            speed: 650,
            autoplay: {
                delay: 4500,
                disableOnInteraction: false,
                pauseOnMouseEnter: true
            },
            pagination: {
                el: '.ps-news-pagination',
                clickable: true,
                dynamicBullets: true
            },
            navigation: {
                nextEl: '.ps-news-next',
                prevEl: '.ps-news-prev'
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                    spaceBetween: 20
                },
                992: {
                    slidesPerView: 3,
                    spaceBetween: 24
                }
            }
        });
    }

    // Inicialização do Carrossel de Depoimentos da Home (Loop, Autoplay Suave e Controles)
    if ($('.ps-home-testimonial-carousel').length && typeof Swiper !== 'undefined') {
        var testSlidesCount = $('.ps-home-testimonial-carousel .swiper-slide').length;
        new Swiper('.ps-home-testimonial-carousel', {
            slidesPerView: 1,
            spaceBetween: 20,
            loop: testSlidesCount > 3,
            speed: 700,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
                pauseOnMouseEnter: true
            },
            pagination: {
                el: '.ps-testimonial-pagination',
                clickable: true,
                dynamicBullets: true
            },
            navigation: {
                nextEl: '.ps-testimonial-next',
                prevEl: '.ps-testimonial-prev'
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                    spaceBetween: 20
                },
                992: {
                    slidesPerView: 3,
                    spaceBetween: 24
                }
            }
        });
    }

    // Controle do Botão e Popup do WhatsApp Flutuante
    var $btnWhatsappFloat = $('#btnFocoWhatsappFloat');
    var $popupSupport = $('#popupSupportWhatsapp');
    var $btnCloseSupport = $('#btnCloseSupportPopup');
    var $btnTopo = $('#btnVoltarAoTopo');

    if ($btnWhatsappFloat.length && $popupSupport.length) {
        $btnWhatsappFloat.on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $popupSupport.toggleClass('show');
        });

        if ($btnCloseSupport.length) {
            $btnCloseSupport.on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $popupSupport.removeClass('show');
            });
        }

        $(document).on('click', function(e) {
            if (!$(e.target).closest('#popupSupportWhatsapp, #btnFocoWhatsappFloat').length) {
                $popupSupport.removeClass('show');
            }
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $popupSupport.hasClass('show')) {
                $popupSupport.removeClass('show');
            }
        });
    }

    // Botão Voltar ao Topo com anel animado de progresso ao rolar a página
    if ($btnTopo.length) {
        var $progressCircle = $btnTopo.find('.scroll-progress-bar');
        var circleCircumference = 2 * Math.PI * 16.5;
        if ($progressCircle.length) {
            $progressCircle.css({
                strokeDasharray: circleCircumference,
                strokeDashoffset: circleCircumference
            });
        }

        function atualizarBotaoVoltarTopo() {
            var scrollTop = $(window).scrollTop();
            var docHeight = $(document).height() - $(window).height();
            var progress = docHeight > 0 ? Math.min(1, Math.max(0, scrollTop / docHeight)) : 0;

            if ($progressCircle.length) {
                $progressCircle.css('strokeDashoffset', circleCircumference * (1 - progress));
            }

            // Garante que os botões flutuantes fiquem sempre acima da barra de créditos do rodapé
            var baseWaBottom = 84;
            var footerBottomEl = document.querySelector('.foco-footer-bottom');
            if (footerBottomEl) {
                var fRect = footerBottomEl.getBoundingClientRect();
                var visibleCreditsHeight = window.innerHeight - fRect.top;
                if (visibleCreditsHeight > 0) {
                    baseWaBottom = Math.max(84, Math.ceil(visibleCreditsHeight) + 14);
                }
            }
            var $waFloat = $('.foco-whatsapp-float');
            if ($waFloat.length) {
                $waFloat.css('bottom', baseWaBottom + 'px');
            }
            $btnTopo.css('bottom', (baseWaBottom + 72) + 'px');

            var popupAberto = $popupSupport.length && $popupSupport.hasClass('show');
            if (scrollTop > 180 && !popupAberto) {
                $btnTopo.addClass('visible');
            } else {
                $btnTopo.removeClass('visible');
            }
        }

        $(window).on('scroll resize', atualizarBotaoVoltarTopo);
        $btnWhatsappFloat.on('click', function() {
            setTimeout(atualizarBotaoVoltarTopo, 20);
        });
        $(document).on('click keydown', function() {
            setTimeout(atualizarBotaoVoltarTopo, 20);
        });
        atualizarBotaoVoltarTopo();

        $btnTopo.on('click', function(e) {
            e.preventDefault();
            $('html, body').stop().animate({ scrollTop: 0 }, 400);
        });
    }

    // ScrollSpy Inteligente & Navegação Suave (apenas âncoras reais na página, ignorando toggles de submenu)
    $('a.nav-link[href^="#"]:not([data-bs-toggle]), a.android-nav-item[href^="#"]:not([data-bs-toggle]):not([data-bs-target])').on('click', function (e) {
        var targetHash = $(this).attr('href');
        if (!targetHash || targetHash === '#' || targetHash === '#!' || targetHash.indexOf('#drawerSub') === 0) return;

        var $target = $(targetHash);
        if ($target.length) {
            e.preventDefault();
            var headerHeight = $('#focoHeader').outerHeight() || 80;
            var posFinal = targetHash === '#inicio' ? 0 : Math.max(0, $target.offset().top - headerHeight + 5);

            $('html, body').stop().animate({
                scrollTop: posFinal
            }, 450, 'swing');

            var drawerEl = document.getElementById('menuDrawerAndroid');
            if (drawerEl) {
                var bsOffcanvas = bootstrap.Offcanvas.getInstance(drawerEl);
                if (bsOffcanvas) bsOffcanvas.hide();
            }
        }
    });

    // Abertura automática de submenu no hover em telas grandes (Desktop >= 1200px)
    function setupDesktopHoverDropdowns() {
        if (!window.matchMedia('(min-width: 1200px)').matches) {
            $('.foco-navbar .nav-item.dropdown').off('mouseenter.psHover mouseleave.psHover');
            return;
        }

        $('.foco-navbar .nav-item.dropdown').each(function () {
            var $dropdown = $(this);
            var $toggle = $dropdown.find('> .dropdown-toggle');
            var $menu = $dropdown.find('> .dropdown-menu');
            var hoverTimer;

            $dropdown.off('mouseenter.psHover mouseleave.psHover mouseover.psHover mouseout.psHover')
                .on('mouseenter.psHover mouseover.psHover', function () {
                    clearTimeout(hoverTimer);
                    $('.foco-navbar .nav-item.dropdown').not($dropdown).removeClass('show')
                        .find('> .dropdown-toggle').attr('aria-expanded', 'false')
                        .end().find('> .dropdown-menu').removeClass('show');

                    $dropdown.addClass('show');
                    $toggle.attr('aria-expanded', 'true');
                    $menu.addClass('show');
                })
                .on('mouseleave.psHover mouseout.psHover', function (e) {
                    if (this.contains(e.relatedTarget)) return;

                    hoverTimer = setTimeout(function () {
                        $dropdown.removeClass('show');
                        $toggle.attr('aria-expanded', 'false');
                        $menu.removeClass('show');
                    }, 150);
                });

            // No desktop, previne que clicar no link pai de âncora feche o menu já aberto pelo hover
            $toggle.off('click.psHover').on('click.psHover', function (e) {
                if (window.matchMedia('(min-width: 1200px)').matches) {
                    var href = $(this).attr('href');
                    if (href === '#' || href === '' || !href) {
                        e.preventDefault();
                    }
                }
            });
        });
    }

    setupDesktopHoverDropdowns();
    var resizeDropdownTimer;
    $(window).on('resize', function () {
        clearTimeout(resizeDropdownTimer);
        resizeDropdownTimer = setTimeout(setupDesktopHoverDropdowns, 100);
    });

    // Controle de Submenus no Menu Móvel Deslizante
    // 1. Evita fechamento acidental ao clicar nos botões de abrir/fechar submenu
    $(document).on('click', '#menuDrawerAndroid .android-nav-group [data-bs-toggle="collapse"]', function (e) {
        e.stopPropagation();
    });

    // 2. Fecha o menu deslizante quando o usuário clica em um link de página real (que navega de fato)
    $(document).on('click', '#menuDrawerAndroid a.android-nav-item:not([data-bs-toggle="collapse"])', function () {
        var href = $(this).attr('href');
        if (href && href !== '#' && href !== '#!' && href.indexOf('#drawerSub') === -1) {
            var drawerEl = document.getElementById('menuDrawerAndroid');
            if (drawerEl) {
                var bsOffcanvas = bootstrap.Offcanvas.getInstance(drawerEl);
                if (bsOffcanvas) {
                    setTimeout(function() {
                        bsOffcanvas.hide();
                    }, 120);
                }
            }
        }
    });

    // Sanfona Exclusiva no Menu Lateral: ao abrir um menu, fecha os outros automaticamente
    var $drawerAccordion = $('#drawerNavAccordion');
    if ($drawerAccordion.length) {
        $drawerAccordion.on('show.bs.collapse', '.collapse', function () {
            $drawerAccordion.find('.collapse.show').not(this).collapse('hide');
        });
    }

    // Submissão do Formulário de Contato via AJAX com SweetAlert2
    $('#formContatoSite').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var originalBtn = $btn.html();

        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> Enviando...');

        $.ajax({
            url: $form.attr('action') || 'contato_ajax.php',
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).html(originalBtn);
                if (res.success || res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Mensagem Enviada!',
                        text: res.message || 'Obrigado por entrar em contato! Retornaremos em instantes.',
                        confirmButtonColor: '#0a6b74'
                    });
                    $form[0].reset();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Atenção',
                        text: res.message || 'Não foi possível enviar sua mensagem. Tente novamente.',
                        confirmButtonColor: '#0a6b74'
                    });
                }
            },
            error: function () {
                $btn.prop('disabled', false).html(originalBtn);
                Swal.fire({
                    icon: 'success',
                    title: 'Mensagem Registrada!',
                    text: 'Recebemos sua mensagem e entraremos em contato rapidamente pelo WhatsApp ou Telefone.',
                    confirmButtonColor: '#0a6b74'
                });
                $form[0].reset();
            }
        });
    });

    // ==========================================================================
    // GERENCIADOR UNIFICADO DE TEMA DARK / LIGHT DO PORTAL PRONTO SAÚDE (ISOLADO)
    // ==========================================================================
    var isThemeToggleAllowed = <?= (int)($frontend_dark_mode_status ?? 1); ?>;

    function applyFrontendTheme(theme) {
        if (!isThemeToggleAllowed) {
            document.documentElement.setAttribute('data-bs-theme', 'light');
            return;
        }
        var resolved = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', resolved);
        localStorage.setItem('pronto_frontend_theme', resolved);

        // Atualizar textos e estados dos botões
        var isDark = resolved === 'dark';
        $('.btn-theme-toggle-frontend .text-theme-label').text(isDark ? 'Escuro' : 'Claro');
        $('.btn-theme-toggle-mobile .text-theme-label').text(isDark ? 'Modo Escuro' : 'Modo Claro');

        // Disparar evento global para componentes que reagem à mudança de tema
        window.dispatchEvent(new CustomEvent('prontoThemeChanged', { detail: { theme: resolved, raw: theme } }));
    }

    if (isThemeToggleAllowed) {
        // Inicializa com o tema salvo no frontend ou padrão 'light' (nunca herdando do admin)
        var currentStoredTheme = localStorage.getItem('pronto_frontend_theme') || 'light';
        applyFrontendTheme(currentStoredTheme);

        $(document).on('click', '#btnThemeToggleFrontend, #btnThemeToggleMobile', function (e) {
            e.preventDefault();
            var current = document.documentElement.getAttribute('data-bs-theme') || 'light';
            var next = current === 'dark' ? 'light' : 'dark';
            applyFrontendTheme(next);
            
            if (window.toastr) {
                toastr.info('Tema visual: ' + (next === 'dark' ? 'Modo Escuro' : 'Modo Claro'), 'Aparência', { timeOut: 2000, positionClass: 'toast-bottom-right' });
            }
        });
    } else {
        document.documentElement.setAttribute('data-bs-theme', 'light');
    }

    // ==========================================================================
    // SISTEMA UNIVERSAL DE TOOLTIPS BOOTSTRAP (SUBSTITUI TITLE EM TODO O SITE)
    // ==========================================================================
    function initPublicTooltips() {
        if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) return;
        document.querySelectorAll('[title], [data-bs-toggle="tooltip"], [data-bs-title]').forEach(function (el) {
            if (el.tagName === 'TITLE' || el.tagName === 'IFRAME') return;
            var txt = (el.getAttribute('title') || el.getAttribute('data-bs-title') || '').trim();
            if (!txt) return;

            el.setAttribute('data-bs-title', txt);
            el.setAttribute('data-bs-toggle', 'tooltip');
            el.removeAttribute('title');

            if (!bootstrap.Tooltip.getInstance(el)) {
                try {
                    new bootstrap.Tooltip(el, {
                        animation: true,
                        trigger: 'hover',
                        boundary: 'window',
                        delay: { show: 120, hide: 60 },
                        container: 'body'
                    });
                } catch(e){}
            }
        });
    }

    initPublicTooltips();

    // Delegação no mouseover para elementos dinâmicos
    document.addEventListener('mouseover', function (e) {
        var el = e.target.closest('[title]');
        if (el && el.tagName !== 'TITLE' && el.tagName !== 'IFRAME') {
            var txt = (el.getAttribute('title') || '').trim();
            if (txt) {
                el.setAttribute('data-bs-title', txt);
                el.setAttribute('data-bs-toggle', 'tooltip');
                el.removeAttribute('title');
                if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                    var inst = bootstrap.Tooltip.getInstance(el);
                    if (!inst) {
                        inst = new bootstrap.Tooltip(el, {
                            animation: true,
                            trigger: 'hover',
                            boundary: 'window',
                            delay: { show: 80, hide: 50 },
                            container: 'body'
                        });
                        inst.show();
                    }
                }
            }
        }
    }, { passive: true });

    // Oculta tooltips no clique para não travar na tela
    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-bs-toggle="tooltip"], [data-bs-title], .btn, a, button');
        if (el && typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            try {
                var inst = bootstrap.Tooltip.getInstance(el);
                if (inst) inst.hide();
            } catch(e){}
        }
        document.querySelectorAll('.tooltip').forEach(function(t) { t.remove(); });
    }, true);
});
</script>
<?php if (!empty($GLOBALS['ps_admin_preview_notice']) && function_exists('pronto_is_admin_logged') && pronto_is_admin_logged()): ?>
<div id="psAdminPreviewBanner" style="position:fixed;bottom:16px;left:16px;z-index:9990;max-width:440px;background:rgba(15,23,42,0.92);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);color:#f8fafc;border:1px solid rgba(245,158,11,0.55);border-radius:12px;padding:10px 14px;box-shadow:0 10px 28px rgba(0,0,0,0.3);display:flex;align-items:center;gap:10px;font-size:0.82rem;line-height:1.35;">
    <span style="display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;background:rgba(245,158,11,0.2);color:#fbbf24;flex-shrink:0;">
        <i class="fas fa-eye"></i>
    </span>
    <div style="flex:1;min-width:0;">
        <div style="font-weight:700;color:#fbbf24;font-size:0.75rem;text-transform:uppercase;letter-spacing:.04em;">Modo Preview Admin</div>
        <div><?= htmlspecialchars($GLOBALS['ps_admin_preview_notice'], ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <a href="<?= BASE_URL; ?>admin/page.php" style="background:#0a6b74;color:#fff;text-decoration:none;padding:5px 10px;border-radius:8px;font-weight:600;white-space:nowrap;font-size:0.76rem;">Painel</a>
    <button type="button" onclick="var b=document.getElementById('psAdminPreviewBanner');if(b)b.remove();" aria-label="Fechar aviso" style="background:transparent;border:0;color:#94a3b8;font-size:1.1rem;line-height:1;padding:0 2px;cursor:pointer;">&times;</button>
</div>
<?php endif; ?>
</body>
</html>
