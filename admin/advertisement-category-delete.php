<?php
require_once('header.php');
require_once(__DIR__ . '/inc/advertisement_admin_helper.php');

$id = (int)($_REQUEST['id'] ?? 0);
if ($id > 0) {
    $st = $pdo->prepare("SELECT adv_photo FROM tbl_advertisement_category WHERE adv_id = ? LIMIT 1");
    $st->execute([$id]);
    $photo = (string)$st->fetchColumn();
    if ($photo !== '') {
        pronto_adv_delete_file($photo);
    }
    $del = $pdo->prepare("DELETE FROM tbl_advertisement_category WHERE adv_id = ?");
    $del->execute([$id]);
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Location: advertisement-category.php');
exit;
