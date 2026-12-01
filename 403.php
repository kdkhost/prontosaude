<?php
http_response_code(403);
require_once(__DIR__ . '/admin/config.php');
require_once(__DIR__ . '/inc/status_page_renderer.php');

pronto_render_status_page($pdo ?? null, [
    'code'        => '403',
    'eyebrow'     => 'Permissão Necessária',
    'page_title'  => '403 - Acesso Restrito | {empresa}',
    'title'       => 'Acesso restrito a esta área',
    'description' => 'Você não possui autorização para visualizar este conteúdo. Se faz parte da equipe administrativa, acesse o painel com suas credenciais.',
    'accent'      => '#d97706',
    'actions'     => [
        ['label' => 'Acessar painel', 'href' => '{base}admin/login.php', 'icon' => 'bi bi-shield-lock', 'class' => 'ps-st-btn-primary'],
        ['label' => 'Voltar ao início', 'href' => '{base}', 'icon' => 'bi bi-house', 'class' => 'ps-st-btn-secondary'],
    ],
]);
