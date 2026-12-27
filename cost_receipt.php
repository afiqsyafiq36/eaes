<?php
// Papar resit: hanya pemiliknya
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/cost_lib.php';
cost_setup($hubung);
$row = rbac_query($hubung, 'SELECT mime, data FROM cost_receipts WHERE item_id = ? AND owner_id = ?', 'ii', (int) ($_GET['id'] ?? 0), (int) $_SESSION['id'])[0] ?? null;
if (!$row) {
    http_response_code(404);
    exit('Resit tidak dijumpai.');
}
header('Content-Type: ' . $row['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $row['data'];
