<?php
require_once('header.php');

$id = (int)($_REQUEST['id'] ?? 0);
if ($id <= 0) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: trabalhe-conosco.php');
    exit;
}

$statement = $pdo->prepare("SELECT foto FROM tbl_trabalhe WHERE id = ? LIMIT 1");
$statement->execute([$id]);
$photo = (string)$statement->fetchColumn();

if ($photo !== '') {
    $safe = basename($photo);
    if ($safe !== '' && is_file('../assets/uploads/' . $safe)) {
        @unlink('../assets/uploads/' . $safe);
    }
}

$statement = $pdo->prepare("DELETE FROM tbl_trabalhe WHERE id = ?");
$statement->execute([$id]);

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Location: trabalhe-conosco.php');
exit;
