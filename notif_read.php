<?php
// Tandai notifikasi sebagai dibaca: satu item (key) atau semua (all)
require_once __DIR__ . '/auth.php';
eaes_require('admin', 'pelajar', 'pensyarah');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/notif_lib.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}
if (!empty($_POST['all'])) {
    notif_mark($hubung);
} elseif (is_string($_POST['key'] ?? null)) {
    notif_mark($hubung, $_POST['key']);
}
http_response_code(204);
