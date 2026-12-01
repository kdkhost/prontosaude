<?php
http_response_code(503);
header('Retry-After: 3600');

require_once(__DIR__ . '/admin/config.php');
require_once(__DIR__ . '/inc/status_page_renderer.php');

pronto_render_status_page($pdo ?? null, [
    'code'        => '',
    'eyebrow'     => 'Atualização Programada',
    'page_title'  => 'Em Manutenção | {empresa}',
    'title'       => 'Portal em manutenção temporária',
    'description' => 'Estamos realizando ajustes técnicos programados para manter o atendimento digital mais estável e seguro. Retornaremos em breve.',
    'accent'      => '#0a6b74',
    'channels'    => true,
    'show_time'   => true,
]);
