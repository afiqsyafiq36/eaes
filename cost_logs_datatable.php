<?php
// Data jadual log (DataTables server-side), hanya milik pengguna semasa
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/cost_lib.php';
cost_setup($hubung);
$owner = (int) $_SESSION['id'];
$request = cost_table_request();

$total = (int) rbac_query($hubung, 'SELECT COUNT(*) AS n FROM cost_logs WHERE owner_id = ?', 'i', $owner)[0]['n'];
$where = 'owner_id = ? AND (action LIKE ? OR detail LIKE ?)';
$filtered = (int) rbac_query($hubung, "SELECT COUNT(*) AS n FROM cost_logs WHERE $where", 'iss', $owner, $request['search'], $request['search'])[0]['n'];
$order = [0 => 'id', 1 => 'action', 2 => 'detail'][$request['column']] ?? 'id';
$rows = rbac_query($hubung, "SELECT * FROM cost_logs WHERE $where ORDER BY $order {$request['direction']}, id DESC LIMIT {$request['start']}, {$request['length']}", 'iss', $owner, $request['search'], $request['search']);
$data = [];
foreach ($rows as $row) {
    $data[] = [eh(date('j/n/y g:i a', (int) $row['at'])), eh($row['action']), eh($row['detail'])];
}
cost_table_reply($total, $filtered, $data);
