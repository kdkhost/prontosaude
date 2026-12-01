<?php
/**
 * Helper e Validador Exclusivo de Campos para Vagas (Trabalhe Conosco)
 * Garante que cada campo de tbl_trabalhe receba estritamente o tipo de dado correto.
 */

if (!function_exists('pronto_vaga_limpar_texto')) {
    function pronto_vaga_limpar_texto($raw) {
        $spaced = str_ireplace(
            ['<br>', '<br/>', '<br />', '</p>', '</li>', '</h1>', '</h2>', '</h3>', '</div>'],
            ' ',
            (string)($raw ?? '')
        );
        $plain = trim(html_entity_decode(strip_tags($spaced), ENT_QUOTES, 'UTF-8'));
        $plain = preg_replace('/\s+/u', ' ', $plain);
        return ($plain === '0') ? '' : trim($plain);
    }
}

if (!function_exists('pronto_vaga_unidades_oficiais')) {
    function pronto_vaga_unidades_oficiais(PDO $pdo) {
        $unidades = [
            'Pronto Saúde - Anil',
            'Pronto Saúde - Gardênia Azul',
            'Pronto Atendimento Central',
            'Todas as Unidades',
            'Híbrido',
            'Home Office / Remoto'
        ];

        try {
            $deps = $pdo->query("SELECT dep_name FROM tbl_department ORDER BY dep_name ASC")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($deps as $d) {
                $d = trim((string)$d);
                if ($d !== '' && !in_array($d, $unidades, true)) {
                    $unidades[] = $d;
                }
            }
        } catch (Exception $e) {}

        return $unidades;
    }
}

if (!function_exists('pronto_vaga_cargas_padrao')) {
    function pronto_vaga_cargas_padrao() {
        return [
            '44 horas semanais',
            '40 horas semanais',
            '36 horas semanais',
            '30 horas semanais',
            '20 horas semanais',
            '180 horas / mês',
            '80 horas / mês',
            'Escala 12x36',
            'Plantão',
            'A combinar'
        ];
    }
}

if (!function_exists('pronto_vaga_validar_campos')) {
    /**
     * Valida e normaliza todos os campos de uma vaga garantindo exclusividade semântica por campo.
     * Retorna ['ok' => bool, 'data' => array, 'errors' => string[]]
     */
    function pronto_vaga_validar_campos(array $post, PDO $pdo) {
        $erros = [];

        $raw_titulo = (string)($post['titulo'] ?? '');
        $raw_local  = (string)($post['local'] ?? '');
        if ($raw_local === '__outro__' && isset($post['local_custom'])) {
            $raw_local = (string)$post['local_custom'];
        }
        $raw_carga = (string)($post['carga'] ?? '');
        if ($raw_carga === '__outra__' && isset($post['carga_custom'])) {
            $raw_carga = (string)$post['carga_custom'];
        }
        $raw_horario    = (string)($post['horario'] ?? '');
        $raw_salario    = (string)($post['salario'] ?? '');
        $raw_requisitos = (string)($post['requisitos'] ?? '');
        $raw_beneficios = (string)($post['beneficios'] ?? '');
        $raw_detalhes   = (string)($post['detalhes'] ?? '');
        $status         = (isset($post['status']) && (int)$post['status'] === 1) ? 1 : 0;

        $titulo  = pronto_vaga_limpar_texto($raw_titulo);
        $local   = pronto_vaga_limpar_texto($raw_local);
        $carga   = pronto_vaga_limpar_texto($raw_carga);
        $horario = pronto_vaga_limpar_texto($raw_horario);
        $salario = pronto_vaga_limpar_texto($raw_salario);

        // 1. Cargo / Título
        if ($titulo === '' || mb_strlen($titulo, 'UTF-8') < 3) {
            $erros[] = 'Informe o cargo ou título da vaga (mínimo de 3 caracteres).';
        } elseif (mb_strlen($titulo, 'UTF-8') > 150) {
            $erros[] = 'O campo Cargo / Título deve ter no máximo 150 caracteres.';
        }

        // 2. Local / Unidade de Trabalho (exclusivo para unidade/localidade curta, nunca descrições/HTML)
        if ($local === '') {
            $erros[] = 'Selecione ou informe a Unidade / Local de Trabalho.';
        } elseif ($raw_local !== strip_tags($raw_local)) {
            $erros[] = 'O campo Unidade / Local de Trabalho não aceita HTML ou listas; informe apenas o nome da unidade ou bairro.';
        } elseif (mb_strlen($local, 'UTF-8') > 90) {
            $erros[] = 'O campo Unidade / Local de Trabalho deve ser curto (máximo 90 caracteres). Coloque atribuições no campo Requisitos.';
        }

        // 3. Carga Horária (exclusivo para jornada/escala, não pode conter nome de unidade ou HTML)
        if ($carga === '') {
            $carga = 'A combinar';
        } elseif ($raw_carga !== strip_tags($raw_carga) || mb_strlen($carga, 'UTF-8') > 60) {
            $erros[] = 'O campo Carga Horária é exclusivo para jornada ou escala (ex.: 44 horas semanais, Escala 12x36, A combinar).';
        } else {
            $unidades = pronto_vaga_unidades_oficiais($pdo);
            foreach ($unidades as $u) {
                if (mb_strtolower($carga, 'UTF-8') === mb_strtolower($u, 'UTF-8')) {
                    $erros[] = 'O campo Carga Horária não deve conter nome de unidade ("' . $u . '"). Informe horas ou escala de trabalho.';
                    break;
                }
            }
        }

        // 4. Horário / Turno (exclusivo para faixa de horário)
        if ($raw_horario !== strip_tags($raw_horario) || mb_strlen($horario, 'UTF-8') > 80) {
            $erros[] = 'O campo Horário de Trabalho deve conter apenas horários ou turno (máximo 80 caracteres).';
        }

        // 5. Salário / Remuneração (exclusivo para valor/faixa salarial; vazio ou zero vira A Combinar)
        $sal_sem_zero = trim((string)preg_replace('/^(r\$\s*)?0+([,.]0+)?$/i', '', $salario));
        if (isset($post['salario_a_combinar']) && (string)$post['salario_a_combinar'] === '1') {
            $salario = 'A Combinar';
        } elseif ($salario === '' || $sal_sem_zero === '') {
            $salario = 'A Combinar';
        } elseif ($raw_salario !== strip_tags($raw_salario) || mb_strlen($salario, 'UTF-8') > 60) {
            $erros[] = 'O campo Salário é exclusivo para o valor ou faixa salarial (ex.: R$ 1.800,00 ou A Combinar).';
        }

        // 6. Requisitos (obrigatório, rico em HTML)
        $req_plain = pronto_vaga_limpar_texto($raw_requisitos);
        if ($req_plain === '' || mb_strlen($req_plain, 'UTF-8') < 5) {
            $erros[] = 'Informe os requisitos e atribuições da vaga no campo Requisitos.';
        }

        // 7. Benefícios e Detalhes (ricos em HTML, removem valores vazios legados como '0')
        $benef_plain = pronto_vaga_limpar_texto($raw_beneficios);
        $beneficios  = ($benef_plain !== '') ? trim($raw_beneficios) : '';

        $det_plain = pronto_vaga_limpar_texto($raw_detalhes);
        $detalhes  = ($det_plain !== '') ? trim($raw_detalhes) : '';

        return [
            'ok' => empty($erros),
            'data' => [
                'titulo'     => $titulo,
                'local'      => $local,
                'carga'      => $carga,
                'horario'    => $horario,
                'salario'    => $salario,
                'requisitos' => trim($raw_requisitos),
                'beneficios' => $beneficios,
                'detalhes'   => $detalhes,
                'status'     => $status
            ],
            'errors' => $erros
        ];
    }
}
