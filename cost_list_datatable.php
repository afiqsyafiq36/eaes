<?php
// Data jadual bil (DataTables server-side), hanya milik pengguna semasa
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/cost_lib.php';
$owner = cost_begin($hubung);
$request = cost_table_request();

$where = cost_scope($hubung, $owner, 'i.');
$types = '';
$values = [];
if (preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? ''))) {
    $where .= ' AND i.month = ?';
    $types .= 's';
    $values[] = $_GET['month'];
}
if (in_array($_GET['status'] ?? '', ['paid', 'unpaid'], true)) {
    $where .= ' AND i.paid = ' . ($_GET['status'] === 'paid' ? 1 : 0);
}
// rbac_query memerlukan sekurang-kurangnya satu parameter
$where .= ' AND i.id > ?';
$types .= 'i';
$values[] = 0;
$total = (int) rbac_query($hubung, "SELECT COUNT(*) AS n FROM cost_items i WHERE $where", $types, ...$values)[0]['n'];
$where .= ' AND (i.name LIKE ? OR i.category LIKE ?)';
$types .= 'ss';
array_push($values, $request['search'], $request['search']);
$filtered = (int) rbac_query($hubung, "SELECT COUNT(*) AS n FROM cost_items i WHERE $where", $types, ...$values)[0]['n'];
$order = [0 => 'i.month', 1 => 'i.name', 2 => 'i.amount', 3 => 'i.paid'][$request['column']] ?? 'i.month';
$rows = rbac_query($hubung, "SELECT i.*, r.item_id AS receipt, a.username AS owner_name FROM cost_items i LEFT JOIN cost_receipts r ON r.item_id = i.id LEFT JOIN akaun a ON a.id = i.owner_id WHERE $where
    ORDER BY $order {$request['direction']}, i.category, i.id LIMIT {$request['start']}, {$request['length']}", $types, ...$values);

$siteNames = site_names($hubung);
$data = [];
foreach ($rows as $row) {
    $bill = ['id' => (int) $row['id'], 'site' => (string) $row['site_id'], 'date' => cost_date_input($row['month'] . '-01'), 'category' => $row['category'], 'name' => $row['name'], 'account' => $row['account'],
        'amount' => (string) $row['amount'], 'due' => cost_date_input($row['due']), 'paid' => (string) $row['paid'], 'receipt' => $row['receipt'] ? 'cost_receipt.php?id=' . (int) $row['id'] : ''];
    $name = '<a href="#" class="open-bill" data-bill="' . eh(json_encode($bill)) . '">' . eh($row['name']) . '</a><small class="text-muted" style="display:block">' . eh($row['category']) . (isset($siteNames[(int) $row['site_id']]) ? ' · ' . eh($siteNames[(int) $row['site_id']]) : '') . ($row['due'] ? ' · due ' . eh(cost_date($row['due'])) : '') . '</small>';
    $state = $row['paid']
        ? '<span class="label label-success" title="' . eh(cost_date($row['paid_on'])) . '">Dah Bayar</span>'
        : '<button type="button" class="btn btn-xs btn-warning pay-bill" data-id="' . (int) $row['id'] . '" data-name="' . eh($row['name'] . ' · ' . cost_month_name($row['month']) . ' · ' . cost_money($row['amount'])) . '">Bayar</button>';
    $other = (int) $row['owner_id'] !== $owner;
    if ($other && cost_all_access($hubung, $owner)) {
        $name .= '<small class="text-muted">oleh ' . eh($row['owner_name'] ?? '-') . '</small>';
    } elseif ($other) {
        // Rekod dikongsi: paparan sahaja
        $name = eh($row['name']) . '<small class="text-muted" style="display:block">' . eh($row['category']) . (isset($siteNames[(int) $row['site_id']]) ? ' · ' . eh($siteNames[(int) $row['site_id']]) : '') . ' · oleh ' . eh($row['owner_name'] ?? '-') . '</small>';
        $state = $row['paid'] ? '<span class="label label-success">Dah Bayar</span>' : '<span class="label label-warning">Belum</span>';
    }
    $data[] = [eh(cost_month_name($row['month'])), $name, eh(cost_money($row['amount'])), $state];
}
cost_table_reply($total, $filtered, $data);
