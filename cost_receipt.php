<?php
// Papar resit: pemiliknya atau System Engineer
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/cost_lib.php';
cost_setup($hubung);
$row = rbac_query($hubung, 'SELECT owner_id, mime, data FROM cost_receipts WHERE item_id = ?', 'i', (int) ($_GET['id'] ?? 0))[0] ?? null;
if ($row && (int) $row['owner_id'] !== (int) $_SESSION['id'] && !cost_all_access($hubung, (int) $_SESSION['id'])) {
    $row = null;
}
if (!$row) {
    http_response_code(404);
    exit('Resit tidak dijumpai.');
}
header('Content-Type: ' . $row['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $row['data'];
