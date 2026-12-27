<?php
// Tanda rekod external sebagai sudah dilihat bila loceng dibuka
require_once __DIR__ . '/auth.php';
eaes_require('admin', 'pelajar', 'pensyarah');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/notif_lib.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}
notif_setup($hubung);
rbac_query($hubung, 'REPLACE INTO notif_seen (user_id, at) VALUES (?, ?)', 'ii', (int) $_SESSION['id'], time());
http_response_code(204);
