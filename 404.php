<?php
http_response_code(404);
require_once(__DIR__ . '/admin/config.php');
require_once(__DIR__ . '/inc/status_page_renderer.php');

pronto_render_status_page($pdo ?? null, [
    'code'        => '404',
    'eyebrow'     => 'Endereço Não Encontrado',
    'page_title'  => '404 - Página Não Encontrada | {empresa}',
    'title'       => 'Não encontramos esta página',
    'description' => 'O link que você acessou pode ter sido movido, removido ou digitado com alguma diferença. Utilize os atalhos abaixo para retornar ao portal.',
    'accent'      => '#0a6b74',
    'actions'     => [
        ['label' => 'Ir para a página inicial', 'href' => '{base}', 'icon' => 'bi bi-house', 'class' => 'ps-st-btn-primary'],
        ['label' => 'Falar no WhatsApp', 'href' => '{wa}', 'icon' => 'bi bi-whatsapp', 'class' => 'ps-st-btn-secondary', 'external' => true],
    ],
]);
