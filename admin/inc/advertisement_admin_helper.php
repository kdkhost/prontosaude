<?php
/**
 * Helpers administrativos compartilhados dos módulos de Publicidade.
 */

if (!function_exists('pronto_adv_ensure_columns')) {
    function pronto_adv_ensure_columns(PDO $pdo, string $table): void {
        static $checked = [];
        if (isset($checked[$table])) {
            return;
        }
        $checked[$table] = true;

        try {
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $colsNeeded = [
                'adv_title'  => ["VARCHAR(150) NULL DEFAULT ''", "VARCHAR(150) DEFAULT ''"],
                'adv_status' => ["VARCHAR(20) NOT NULL DEFAULT 'Show'", "VARCHAR(20) NOT NULL DEFAULT 'Show'"],
            ];

            if ($driver === 'sqlite') {
                $existing = [];
                foreach ($pdo->query("PRAGMA table_info({$table})")->fetchAll(PDO::FETCH_ASSOC) as $c) {
                    $existing[strtolower($c['name'] ?? '')] = true;
                }
                foreach ($colsNeeded as $col => $defs) {
                    if (!isset($existing[$col])) {
                        $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$col} {$defs[1]}");
                    }
                }
            } else {
                $existing = [];
                foreach ($pdo->query("SHOW COLUMNS FROM {$table}")->fetchAll(PDO::FETCH_ASSOC) as $c) {
                    $existing[strtolower($c['Field'] ?? '')] = true;
                }
                foreach ($colsNeeded as $col => $defs) {
                    if (!isset($existing[$col])) {
                        $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$col} {$defs[0]}");
                    }
                }
            }
        } catch (Exception $e) {}
    }
}

if (!function_exists('pronto_adv_process_upload')) {
    /**
     * Valida e salva imagem de banner publicitário em assets/uploads/.
     * Retorna ['ok' => bool, 'filename' => string, 'error' => string].
     */
    function pronto_adv_process_upload(array $file, string $prefix, string $oldFilename = ''): array {
        if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'filename' => $oldFilename, 'error' => ''];
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'filename' => '', 'error' => 'Falha ao enviar o arquivo de imagem. Tente novamente.'];
        }

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            return ['ok' => false, 'filename' => '', 'error' => 'Formato inválido. Utilize apenas imagens JPG, JPEG, PNG, GIF ou WEBP.'];
        }

        $tmp = $file['tmp_name'] ?? '';
        if (empty($tmp) || @getimagesize($tmp) === false) {
            return ['ok' => false, 'filename' => '', 'error' => 'O arquivo enviado não é uma imagem válida.'];
        }

        $uploadDir = __DIR__ . '/../../assets/uploads/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $finalName = $prefix . '-' . time() . '.' . $ext;
        if (!@move_uploaded_file($tmp, $uploadDir . $finalName)) {
            return ['ok' => false, 'filename' => '', 'error' => 'Não foi possível gravar o arquivo na pasta de uploads.'];
        }

        if ($oldFilename !== '' && $oldFilename !== $finalName) {
            $oldPath = $uploadDir . basename($oldFilename);
            if (file_exists($oldPath) && is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return ['ok' => true, 'filename' => $finalName, 'error' => ''];
    }
}

if (!function_exists('pronto_adv_delete_file')) {
    function pronto_adv_delete_file(string $filename): void {
        $clean = basename(trim($filename));
        if ($clean === '') return;
        $path = __DIR__ . '/../../assets/uploads/' . $clean;
        if (file_exists($path) && is_file($path)) {
            @unlink($path);
        }
    }
}

if (!function_exists('pronto_adv_img_info')) {
    function pronto_adv_img_info(string $filename): array {
        $clean = trim($filename);
        $path = __DIR__ . '/../../assets/uploads/' . $clean;
        if ($clean === '' || !file_exists($path) || !is_file($path)) {
            return ['exists' => false, 'url' => '', 'dims' => '', 'size_kb' => 0, 'is_placeholder' => false];
        }
        $dims = @getimagesize($path);
        $size = (int)@filesize($path);
        $isPlaceholder = ((strpos($clean, 'adv-category-') === 0 || strpos($clean, 'advertisement-sidebar-') === 0) && $size < 3000);
        return [
            'exists'         => true,
            'url'            => '../assets/uploads/' . rawurlencode($clean) . '?v=' . (@filemtime($path) ?: time()),
            'dims'           => $dims ? ($dims[0] . ' × ' . $dims[1] . ' px') : '',
            'size_kb'        => round($size / 1024, 1),
            'is_placeholder' => $isPlaceholder
        ];
    }
}
