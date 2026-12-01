<?php
http_response_code(500);
$pdo = $pdo ?? null;
try {
    if (file_exists(__DIR__ . '/admin/config.php')) {
        require_once(__DIR__ . '/admin/config.php');
    }
} catch (Throwable $e) {}

require_once(__DIR__ . '/inc/status_page_renderer.php');

pronto_render_status_page($pdo instanceof PDO ? $pdo : null, [
    'code'        => '500',
    'eyebrow'     => 'Instabilidade Momentânea',
    'page_title'  => '500 - Instabilidade Temporária | {empresa}',
    'title'       => 'Estamos passando por uma instabilidade técnica',
    'description' => 'Ocorreu uma falha temporária ao processar sua solicitação. Tente atualizar a página dentro de alguns instantes ou entre em contato com nossa equipe.',
    'accent'      => '#dc2626',
    'actions'     => [
        ['label' => 'Tentar novamente', 'href' => '{base}', 'icon' => 'bi bi-arrow-clockwise', 'class' => 'ps-st-btn-primary'],
        ['label' => 'Avisar no WhatsApp', 'href' => '{wa}', 'icon' => 'bi bi-whatsapp', 'class' => 'ps-st-btn-secondary', 'external' => true],
    ],
]);
